<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBaseArticle;
use App\Models\KnowledgeBaseCategory;
use App\Models\ArticleRating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KnowledgeBaseController extends Controller
{
    /**
     * Display a listing of knowledge base articles
     */
    public function index(Request $request)
    {
        $query = KnowledgeBaseArticle::published()->with(['category', 'author']);

        // Apply search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        // Apply category filter
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $articles = $query->orderBy('is_featured', 'desc')
                         ->orderBy('views_count', 'desc')
                         ->paginate(12);

        $categories = KnowledgeBaseCategory::where('is_active', true)->get();
        $featuredArticles = KnowledgeBaseArticle::published()->featured()->with('category')->limit(5)->get();

        return view('knowledge-base.index', compact('articles', 'categories', 'featuredArticles'));
    }

    /**
     * Display the specified article
     */
    public function show(KnowledgeBaseArticle $article)
    {
        // Increment view count
        $article->increment('views_count');

        $relatedArticles = KnowledgeBaseArticle::published()
            ->where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->limit(5)
            ->get();

        return view('knowledge-base.show', compact('article', 'relatedArticles'));
    }

    /**
     * Rate an article
     */
    public function rate(Request $request, KnowledgeBaseArticle $article)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        // Check if user already rated this article
        $existingRating = ArticleRating::where('article_id', $article->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existingRating) {
            $existingRating->update([
                'rating' => $request->rating,
                'comment' => $request->comment,
            ]);
        } else {
            ArticleRating::create([
                'article_id' => $article->id,
                'user_id' => Auth::id(),
                'rating' => $request->rating,
                'comment' => $request->comment,
            ]);
        }

        // Update article rating statistics
        $this->updateArticleRating($article);

        return redirect()->route('knowledge-base.show', $article)
            ->with('success', 'Thank you for your rating!');
    }

    /**
     * Update article rating statistics
     */
    private function updateArticleRating(KnowledgeBaseArticle $article)
    {
        $ratings = $article->ratings;
        $averageRating = $ratings->avg('rating');
        $ratingCount = $ratings->count();

        $article->update([
            'rating' => round($averageRating, 2),
            'rating_count' => $ratingCount,
        ]);
    }
}
