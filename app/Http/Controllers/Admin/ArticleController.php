<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->toString();
        $visibility = $request->input('visibility');
        $status = $request->input('status');

        $articles = Article::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when(
                in_array($visibility, array_keys(Article::VISIBILITIES), true),
                fn ($q) => $q->where('visibility', $visibility)
            )
            ->when(
                in_array($status, ['published', 'draft'], true),
                fn ($q) => $q->where('is_published', $status === 'published')
            )
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.articles.index', compact('articles'));
    }

    public function create()
    {
        return view('admin.articles.form', [
            'article' => new Article,
            'categories' => $this->categories(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        Article::create($data);

        return redirect()->route('admin.articles.index')->with('success', 'Article created.');
    }

    public function edit(Article $article)
    {
        return view('admin.articles.form', [
            'article' => $article,
            'categories' => $this->categories(),
        ]);
    }

    public function update(Request $request, Article $article)
    {
        $article->update($this->validated($request));

        return redirect()->route('admin.articles.index')->with('success', 'Article updated.');
    }

    public function destroy(Article $article)
    {
        $article->delete();

        return back()->with('success', 'Article deleted.');
    }

    private function categories()
    {
        return Article::whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:60'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
            'visibility' => ['required', Rule::in(array_keys(Article::VISIBILITIES))],
        ]);

        // An unticked checkbox sends nothing, so it means "draft".
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
