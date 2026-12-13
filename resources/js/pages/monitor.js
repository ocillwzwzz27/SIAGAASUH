
/**
 * Live monitor sensor wearable - halaman orang tua.
 */
const POLL_INTERVAL_MS = 2500;
const HISTORY_INTERVAL_MS = 30000;

const root = document.getElementById('monitor');

if (root) {
    const { sensorUrl, simulateUrl, historyUrl } = root.dataset;

    const el = Object.fromEntries([
        'bpmValue', 'bpmStatus', 'spo2Value', 'spo2Status',
        'reedCard', 'reedValue', 'updatedAt',
        'alertBox', 'alertDesc', 'alertClose',
        'locationMapWrap', 'locationEmptyBox', 'locationMapFrame',
        'locationCoords', 'locationNameText', 'locationStatusBadge',
        'locationGmapsBtn', 'checkinList', 'checkinEmpty',
        'checkinStatusBadge', 'sensorHistoryBody', 'historyUpdateStatus'
    ].map(id => [id, document.getElementById(id)]));

    const hasValue = v => v !== undefined && v !== null;

    const setStatus = (target, text, level) => {
        if (!target) return;
        const span = document.createElement('span');
        span.className = level;
        span.textContent = text;
        target.replaceChildren(span);
    };


    // ==========================================
    // PENGELOLAAN PERINGATAN KRITIS
    // ==========================================

    // Penyimpanan berdasarkan URL sesi agar setiap sesi terpisah.
    const alertStorageKey = `siagaasuh_alert_${sensorUrl}`;

    const readStorage = key => {
        try {
            return localStorage.getItem(key);
        } catch (error) {
            console.warn('LocalStorage tidak tersedia:', error);
            return null;
        }
    };

    const writeStorage = (key, value) => {
        try {
            if (value === null) {
                localStorage.removeItem(key);
            } else {
                localStorage.setItem(key, value);
            }
        } catch (error) {
            console.warn('Gagal menyimpan status alert:', error);
        }
    };

    let dismissedDoorAlertId = readStorage(
        `${alertStorageKey}_door`
    );

    let dismissedHealthSignature = readStorage(
        `${alertStorageKey}_health`
    );

    let currentDoorAlertId = null;
    let currentHealthSignature = '';

    const renderAlert = data => {
        const messages = [];

        // ------------------------------------------
        // 1. PERINGATAN BPM DAN SPO2
        // ------------------------------------------

        const healthMessages = [];

        if (['rendah', 'tinggi'].includes(data.status_bpm)) {
            healthMessages.push(
                `BPM ${data.bpm} (${data.status_bpm.toUpperCase()})`
            );
        }

        if (data.status_spo2 === 'rendah') {
            healthMessages.push(
                `SpO2 ${data.spo2}% (RENDAH)`
            );
        }

        currentHealthSignature = [
            data.status_bpm,
            data.status_spo2
        ].join('|');

        // Jika kondisi kembali normal, izinkan peringatan
        // muncul lagi apabila terjadi kondisi kritis berikutnya.
        if (healthMessages.length === 0) {
            dismissedHealthSignature = null;
            writeStorage(`${alertStorageKey}_health`, null);
        } else if (
            dismissedHealthSignature !== currentHealthSignature
        ) {
            messages.push(...healthMessages);
        }

        // ------------------------------------------
        // 2. PERINGATAN PINTU TERBUKA
        // ------------------------------------------

        const doorAlert = data.latest_door_alert;

        currentDoorAlertId = doorAlert?.id
            ? String(doorAlert.id)
            : null;

        if (
            doorAlert &&
            doorAlert.id &&
            currentDoorAlertId !== String(dismissedDoorAlertId)
        ) {
            messages.push(
                `PINTU PERNAH TERBUKA: ${doorAlert.pesan} ` +
                `(Pukul ${doorAlert.created_at})`
            );
        }

        // ------------------------------------------
        // 3. TAMPILKAN ALERT
        // ------------------------------------------

        if (!el.alertBox || !el.alertDesc) return;

        if (messages.length === 0) {
            el.alertBox.classList.remove('is-visible');
            return;
        }

        el.alertDesc.textContent =
            messages.join(' | ') +
            ' — Periksa kondisi anak dan pemasangan sensor.';

        el.alertBox.classList.add('is-visible');
    };

    // ------------------------------------------
    // 4. TOMBOL X UNTUK MENUTUP PERINGATAN
    // ------------------------------------------

    if (el.alertClose) {
        el.alertClose.addEventListener('click', () => {

            // Tandai kejadian pintu ini sudah ditutup.
            if (currentDoorAlertId) {
                dismissedDoorAlertId = currentDoorAlertId;

                writeStorage(
                    `${alertStorageKey}_door`,
                    dismissedDoorAlertId
                );
            }

            // Tandai kondisi BPM/SpO2 saat ini sudah ditutup.
            if (currentHealthSignature) {
                dismissedHealthSignature = currentHealthSignature;

                writeStorage(
                    `${alertStorageKey}_health`,
                    dismissedHealthSignature
                );
            }

            // Sembunyikan peringatan langsung.
            el.alertBox?.classList.remove('is-visible');
        });
    }


    const render = data => {
        if (hasValue(data.bpm)) {
            if (el.bpmValue) {
                el.bpmValue.textContent =
                    Number(data.bpm) > 0 ? data.bpm : '--';
            }

            const bpmStates = {
                normal: ['NORMAL', 'is-ok'],
                rendah: ['BPM RENDAH', 'is-bad'],
                tinggi: ['BPM TINGGI', 'is-bad'],
                no_signal: ['TIDAK ADA SINYAL', 'is-warn']
            };

            const [text, level] = bpmStates[data.status_bpm] ||
                ['BELUM TERKONFIRMASI', 'is-warn'];

            setStatus(el.bpmStatus, text, level);
        }

        if (el.spo2Value) {
            el.spo2Value.textContent =
                hasValue(data.spo2) && Number(data.spo2) > 0
                    ? data.spo2 : '--';
        }

        const spo2States = {
            normal: ['OPTIMAL', 'is-ok'],
            rendah: ['SPO2 RENDAH', 'is-bad'],
            no_signal: ['TIDAK ADA SINYAL', 'is-warn']
        };

        const [spo2Text, spo2Level] = spo2States[data.status_spo2] ||
            ['BELUM TERKONFIRMASI', 'is-warn'];

        setStatus(el.spo2Status, spo2Text, spo2Level);

        if (data.reed_status !== undefined) {
            const open = Boolean(data.reed_status);

            if (el.reedValue) {
                el.reedValue.textContent = open ? 'PINTU TERBUKA' : 'PINTU AMAN';
                el.reedValue.classList.toggle('is-alert', open);
            }

            el.reedCard?.classList.toggle('is-alert', open);
        }

        if (data.recorded_at && el.updatedAt) {
            el.updatedAt.textContent = `Terakhir update: ${data.recorded_at}`;
        }

        if (hasValue(data.latitude) && hasValue(data.longitude)) {
            const lat = Number(data.latitude);
            const lng = Number(data.longitude);

            if (Number.isFinite(lat) && Number.isFinite(lng) &&
                Math.abs(lat) <= 90 && Math.abs(lng) <= 180) {
                const coords = `${lat},${lng}`;
                const url = `https://www.openstreetmap.org/export/embed.html?bbox=${lng - 0.004},${lat - 0.004},${lng + 0.004},${lat + 0.004}&layer=mapnik&marker=${lat},${lng}`;

                if (el.locationMapFrame &&
                    el.locationMapFrame.dataset.coords !== coords) {
                    el.locationMapFrame.src = url;
                    el.locationMapFrame.dataset.coords = coords;
                }

                el.locationMapWrap?.classList.remove('hidden');
                el.locationEmptyBox?.classList.add('hidden');

                if (el.locationCoords) {
                    el.locationCoords.textContent =
                        `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                }

                if (el.locationNameText) {
                    el.locationNameText.textContent =
                        data.location_name || 'Titik lokasi perangkat aktif';
                }

                if (el.locationStatusBadge) {
                    el.locationStatusBadge.textContent = 'GPS Aktif';
                    el.locationStatusBadge.className =
                        'text-[10px] font-bold px-2 py-0.5 rounded-full bg-green-100 text-green-700';
                }

                if (el.locationGmapsBtn) {
                    el.locationGmapsBtn.href =
                        `https://www.google.com/maps?q=${lat},${lng}`;
                    el.locationGmapsBtn.classList.remove(
                        'pointer-events-none', 'opacity-50'
                    );
                }
            }
        }

        const ci = data.latest_checkin;

        if (ci && el.checkinList) {
            const exists = [...el.checkinList.querySelectorAll('[data-checkin-id]')]
                .some(card => card.dataset.checkinId === String(ci.id));

            if (!exists) {
                el.checkinEmpty?.remove();

                const card = document.createElement('div');
                card.className =
                    'p-3 rounded-2xl bg-purple-50/40 border border-purple-100 space-y-2';
                card.dataset.checkinId = ci.id;

                const time = document.createElement('p');
                time.className = 'text-[11px] text-gray-500';
                time.textContent =
                    `Pukul ${ci.checked_in_at_time || '-'} WIB · ${ci.checked_in_at_human || ''}`;
                card.appendChild(time);

                if (ci.foto_url) {
                    const link = document.createElement('a');
                    link.href = ci.foto_url;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.className = 'block rounded-xl overflow-hidden';

                    const img = document.createElement('img');
                    img.src = ci.foto_url;
                    img.alt = 'Kondisi Anak';
                    img.className = 'w-full h-44 object-cover';

                    link.appendChild(img);
                    card.appendChild(link);
                }

                if (ci.catatan) {
                    const note = document.createElement('p');
                    note.className =
                        'text-xs text-gray-700 bg-white p-2.5 rounded-xl border border-purple-50';
                    note.textContent = ci.catatan;
                    card.appendChild(note);
                }

                el.checkinList.prepend(card);
            }

            if (el.checkinStatusBadge) {
                el.checkinStatusBadge.textContent =
                    `Terupdate ${ci.checked_in_at_human || ''}`;
                el.checkinStatusBadge.className =
                    'text-[10px] font-bold px-2.5 py-1 rounded-full bg-green-100 text-green-700';
            }
        }

        renderAlert(data);
    };

    let sensorBusy = false;

    const fetchSensorData = async () => {
        if (!sensorUrl || sensorBusy) return;
        sensorBusy = true;

        try {
            const res = await fetch(sensorUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });

            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const data = await res.json();
            render(data);
        } catch (err) {
            console.error('Polling sensor gagal:', err);
        } finally {
            sensorBusy = false;
        }
    };

    const fetchHistory = async () => {
        if (!historyUrl || !el.sensorHistoryBody) return;

        try {
            const res = await fetch(historyUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });

            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const data = await res.json();
            const rows = Array.isArray(data.readings) ? data.readings : [];

            el.sensorHistoryBody.replaceChildren();

            if (!rows.length) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');

                td.colSpan = 5;
                td.className = 'text-center text-gray-500';
                td.textContent = 'Belum ada riwayat detak jantung.';

                tr.appendChild(td);
                el.sensorHistoryBody.appendChild(tr);
            } else {
                rows.forEach(row => {
                    const tr = document.createElement('tr');

                    const hour = String(row.bucket_hour).padStart(2, '0');
                    const minute = Number(row.bucket_index) * 5;
                    const startTime =
                        `${hour}:${String(minute).padStart(2, '0')}`;

                    const endTotal = Number(row.bucket_hour) * 60 +
                        minute + 5;

                    const endTime =
                        `${String(Math.floor(endTotal / 60) % 24).padStart(2, '0')}:` +
                        `${String(endTotal % 60).padStart(2, '0')}`;

                    const date = String(row.bucket_date).slice(0, 10);
                    const [year, month, day] = date.split('-');
                    const formattedDate = `${day}/${month}/${year}`;

                    const average = Number(row.average_bpm);
                    const isCritical = average < 60 || average > 140;

                    const values = [
                        `${startTime}–${endTime} | ${formattedDate}`,
                        `${average} BPM`,
                        `${row.min_bpm}–${row.max_bpm}`,
                        row.total_samples,
                        isCritical ? 'PERHATIAN' : 'NORMAL'
                    ];

                    values.forEach((value, index) => {
                        const td = document.createElement('td');
                        td.textContent = value;

                        if (index === 1) {
                            td.className = isCritical ? 'is-bad' : 'is-ok';
                        }

                        if (index === 4) {
                            const badge = document.createElement('span');
                            badge.className = isCritical
                                ? 'status-pill status-pill--critical'
                                : 'status-pill status-pill--normal';
                            badge.textContent = value;

                            td.replaceChildren(badge);
                        }

                        tr.appendChild(td);
                    });

                    if (isCritical) {
                        tr.classList.add('is-critical');
                    }

                    el.sensorHistoryBody.appendChild(tr);
                });
            }

            if (el.historyUpdateStatus) {
                el.historyUpdateStatus.textContent =
                    `Diperbarui ${new Date().toLocaleTimeString('id-ID')}`;
            }

        } catch (err) {
            console.error('Polling riwayat gagal:', err);

            if (el.historyUpdateStatus) {
                el.historyUpdateStatus.textContent =
                    'Gagal memperbarui riwayat';
            }
        }
    };

    setTimeout(fetchSensorData, 500);
    setInterval(fetchSensorData, POLL_INTERVAL_MS);

    if (historyUrl) {
        fetchHistory();
        setInterval(fetchHistory, HISTORY_INTERVAL_MS);
    }
}
