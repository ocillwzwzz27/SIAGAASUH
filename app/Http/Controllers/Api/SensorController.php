<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\CareSession;
use App\Models\Device;
use App\Models\SensorReading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SensorController extends Controller
{
    // Ambang prototipe, bukan diagnosis medis.
    private const BPM_MIN = 60;
    private const BPM_MAX = 140;
    private const SPO2_MIN = 95;
    // Jumlah pembacaan berturut-turut untuk konfirmasi.
    private const CONFIRM_READINGS = 3;
    // Reset konfirmasi jika data terputus lebih dari 10 detik.
    private const MAX_GAP_SECONDS = 10;
    // Jeda pengiriman ulang notifikasi sejenis.
    private const ALERT_COOLDOWN_MINUTES = 5;

    public function store(Request $request)
    {
        $request->validate([
            'device_code' => 'required|string',
            'device_token' => 'required|string',
            'bpm' => 'required|integer|min:0|max:300',
            'spo2' => 'nullable|integer|min:0|max:100',
            'reed_status' => 'required|boolean',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'location_name' => 'nullable|string|max:150',
        ]);

        $device = Device::where('device_code', $request->device_code)
            ->where('device_token', $request->device_token)
            ->where('aktif', true)
            ->first();

        if (!$device) {
            return response()->json([
                'error' => 'Perangkat tidak valid atau tidak aktif.',
            ], 401);
        }

        $session = CareSession::where('child_id', $device->child_id)
            ->where('status', 'berjalan')
            ->first();

        if (!$session) {
            return response()->json([
                'error' => 'Tidak ada sesi aktif untuk anak ini.',
            ], 404);
        }

        // Ambil pembacaan terakhir sebelum menyimpan yang baru untuk deteksi transisi pintu.
        $previousDoorReading = SensorReading::where('session_id', $session->id)
            ->latest('id')
            ->first();

        // Semua data tetap disimpan, termasuk saat BPM = 0.
        $reading = SensorReading::create([
            'session_id' => $session->id,
            'device_id' => $device->id,
            'bpm' => $request->bpm,
            'spo2' => $request->spo2,
            'reed_status' => $request->reed_status,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'location_name' => $request->location_name,
            'recorded_at' => now(),
        ]);

        $status = $this->filterSensor($session->id, $reading);

        // Notifikasi kondisi sensor yang sudah terkonfirmasi.
        $this->handleSensorAlert($session, $status);

        // Deteksi perubahan status pintu.
        $currentDoorOpen = (bool) $reading->reed_status;

        $previousDoorOpen = (bool) (
            $previousDoorReading?->reed_status ?? false
        );

        // Notifikasi hanya ketika pintu berubah
        // dari tertutup menjadi terbuka.
        if ($currentDoorOpen && !$previousDoorOpen) {
            AppNotification::kirim(
                $session->parent_id,
                'PERINGATAN Sensor Pintu',
                'Pintu terdeteksi terbuka. Periksa kondisi dan lokasi anak.',
                'sensor_alert',
                $session->id
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Data sensor berhasil disimpan.',
            'is_critical' => $status['is_critical'],
            'bpm_status' => $status['bpm_status'],
            'spo2_status' => $status['spo2_status'],
            'signal_valid' => $status['signal_valid'],
            'reed_status' => (bool) $reading->reed_status,
        ]);
    }

    private function filterSensor(
        int $sessionId,
        SensorReading $reading
    ): array {
        $key = "sensor_filter_session_{$sessionId}";
        $now = now()->timestamp;

        $state = Cache::get($key, [
            'bpm_count' => 0,
            'bpm_type' => null,
            'spo2_count' => 0,
            'last_time' => $now,
        ]);

        // Jangan menggabungkan pembacaan yang berjauhan.
        if (($now - $state['last_time']) > self::MAX_GAP_SECONDS) {
            $state['bpm_count'] = 0;
            $state['bpm_type'] = null;
            $state['spo2_count'] = 0;
        }

        $bpm = (int) $reading->bpm;
        $spo2 = $reading->spo2;

        $signalValid = $bpm > 0;

        // BPM 0 = tidak ada sinyal, bukan BPM rendah.
        $bpmType = null;

        if ($signalValid) {
            if ($bpm < self::BPM_MIN) {
                $bpmType = 'rendah';
            } elseif ($bpm > self::BPM_MAX) {
                $bpmType = 'tinggi';
            }
        }

        if ($bpmType === null) {
            $state['bpm_count'] = 0;
            $state['bpm_type'] = null;
        } elseif ($state['bpm_type'] === $bpmType) {
            $state['bpm_count']++;
        } else {
            $state['bpm_type'] = $bpmType;
            $state['bpm_count'] = 1;
        }

        // SpO2 null atau 0 dianggap tidak tersedia.
        $spo2Valid = $spo2 !== null && (int) $spo2 > 0;

        if ($spo2Valid && (int) $spo2 < self::SPO2_MIN) {
            $state['spo2_count']++;
        } else {
            $state['spo2_count'] = 0;
        }

        $state['last_time'] = $now;

        Cache::put($key, $state, now()->addMinutes(10));

        $bpmConfirmed = $bpmType !== null &&
            $state['bpm_count'] >= self::CONFIRM_READINGS;

        $spo2Confirmed = $state['spo2_count'] >=
            self::CONFIRM_READINGS;

        return [
            'signal_valid' => $signalValid,
            'bpm_status' => !$signalValid
                ? 'no_signal'
                : ($bpmConfirmed ? $bpmType : 'normal'),
            'spo2_status' => !$spo2Valid
                ? 'no_signal'
                : ($spo2Confirmed ? 'rendah' : 'normal'),
            'bpm' => $bpm,
            'spo2' => $spo2,
            'is_critical' => $bpmConfirmed || $spo2Confirmed,
        ];
    }

    private function buildAlertMessage(array $status): string
    {
        $alerts = [];

        if (in_array(
            $status['bpm_status'],
            ['rendah', 'tinggi'],
            true
        )) {
            $alerts[] = "BPM {$status['bpm_status']} "
                . "({$status['bpm']} bpm)";
        }

        if ($status['spo2_status'] === 'rendah') {
            $alerts[] = "SpO2 rendah ({$status['spo2']}%)";
        }

        return 'Terdeteksi pembacaan sensor tidak normal: '
            . implode(', ', $alerts)
            . '. Periksa kondisi anak dan pastikan sensor terpasang dengan benar.';
    }

    private function handleSensorAlert(
        CareSession $session,
        array $status
    ): void {
        $key = "sensor_alert_active_session_{$session->id}";

        // Kondisi sudah normal: reset status darurat.
        if (!$status['is_critical']) {
            Cache::forget($key);
            return;
        }

        // Darurat masih berlangsung dan sudah pernah diberitahukan.
        if (Cache::get($key, false)) {
            return;
        }

        // Kirim satu notifikasi saat pertama kali darurat terkonfirmasi.
        AppNotification::kirim(
            $session->parent_id,
            'PERINGATAN Kondisi Anak!',
            $this->buildAlertMessage($status),
            'sensor_alert',
            $session->id
        );

        // Tandai bahwa kejadian darurat sudah diberitahukan.
        // Tidak memakai cooldown agar tidak mengirim ulang
        // selama kondisi darurat masih berlangsung.
        Cache::forever($key, true);
    }

    public function getActiveSession(Request $request)
    {
        $device = Device::where('device_code', $request->device_code)
            ->where('device_token', $request->device_token)
            ->where('aktif', true)
            ->first();

        if (!$device) {
            return response()->json([
                'error' => 'Perangkat tidak valid.',
            ], 401);
        }

        $session = CareSession::where('child_id', $device->child_id)
            ->where('status', 'berjalan')
            ->first();

        return response()->json([
            'active' => $session !== null,
            'session_id' => $session?->id,
        ]);
    }
}
