<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareSession;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = CareSession::with(['parent', 'caregiver', 'child'])
            ->whereNotNull('rating');

        if ($request->filled('rating') && in_array((int) $request->rating, [1, 2, 3, 4, 5], true)) {
            $query->where('rating', (int) $request->rating);
        }

        $reviews = $query->latest('ended_at')->paginate(15)->withQueryString();
        $avgRating = round((float) CareSession::whereNotNull('rating')->avg('rating'), 2);
        $totalReviews = CareSession::whereNotNull('rating')->count();

        return view('admin.reviews.index', compact('reviews', 'avgRating', 'totalReviews'));
    }
}
