<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Setting;
use Illuminate\Http\Request;

class HelpController extends Controller
{
    public function index(Request $request)
    {
        $guest = ! $request->user();
        $search = $request->string('search')->trim()->toString();
        $category = $request->string('category')->trim()->toString();

        // Guests see only public articles. Logged-in users see everything that is published.
        $base = Article::published()->when($guest, fn ($q) => $q->publicOnly());

        $articles = (clone $base)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('category')
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        $categories = (clone $base)
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('help.index', [
            'articles' => $articles,
            'categories' => $categories,
            'helpDesk' => Setting::helpDesk(),
        ]);
    }

    public function show(Request $request, Article $article)
    {
        $user = $request->user();

        // Drafts are visible to the admin only.
        abort_unless($article->is_published || $user?->isAdmin(), 404);

        // Internal articles need a login. After logging in the user comes back here.
        if ($article->visibility === 'internal' && ! $user) {
            return redirect()->guest(route('login'));
        }

        return view('help.show', [
            'article' => $article,
            'helpDesk' => Setting::helpDesk(),
        ]);
    }
}
