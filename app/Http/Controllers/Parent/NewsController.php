<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Support\Facades\Schema;

class NewsController extends Controller
{
    public function index()
    {
        $articles = collect();
        if (Schema::hasTable('announcements')) {
            $articles = Announcement::where('is_published', true)
                ->latest('published_at')
                ->paginate(10);
        }

        return view('parent.news.index', compact('articles'));
    }
}
