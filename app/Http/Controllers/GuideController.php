<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function index(): View
    {
        return view('guides.index', [
            'posts' => Post::published()->latest('published_at')->paginate(9),
        ]);
    }

    public function show(Post $post): View
    {
        abort_unless($post->published_at && $post->published_at->isPast(), 404);

        return view('guides.show', [
            'post' => $post,
            'more' => Post::published()->whereKeyNot($post->id)->latest('published_at')->limit(3)->get(),
        ]);
    }
}
