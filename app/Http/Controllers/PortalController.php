<?php

namespace App\Http\Controllers;

use App\Services\GuideRepository;
use App\Services\NoelLeaderboard;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PortalController extends Controller
{
    public function __construct(private GuideRepository $guides) {}

    public function home()
    {
        return view('portal.home', ['articles' => $this->guides->all(), 'categories' => $this->guides->categories()]);
    }

    public function index(Request $request)
    {
        $validated = $request->validate(['q' => 'nullable|string|max:120', 'category' => 'nullable|string|max:40', 'page' => 'nullable|integer|min:1|max:1000']);
        $query = trim($validated['q'] ?? '');
        $category = $validated['category'] ?? '';
        $all = $this->guides->search($query, $category);
        $page = (int) ($validated['page'] ?? 1);
        $articles = new LengthAwarePaginator($all->forPage($page, 8), $all->count(), 8, $page, ['path' => $request->url(), 'query' => $request->except('page')]);
        return view('portal.index', compact('articles', 'query', 'category') + [
            'categories' => $this->guides->categories(),
            'guideCount' => count((require base_path('content/catalog.php'))['articles']),
        ]);
    }

    public function show(string $slug)
    {
        $article = $this->guides->find($slug);
        $event = $slug === NoelLeaderboard::ARTICLE_SLUG
            ? ['noelLeaderboard' => app(NoelLeaderboard::class)->snapshot()] : [];
        $view = view('portal.article', compact('article') + $this->guides->render($article['markdown']) + [
            'related' => $this->guides->all()->where('category', $article['category'])->where('slug', '!=', $slug)->take(3),
        ] + $event);
        return $event ? response($view)->header('Cache-Control', 'no-store, private') : $view;
    }

    public function noelLeaderboard(NoelLeaderboard $leaderboard)
    {
        $noelLeaderboard = $leaderboard->snapshot();
        return response()->json([
            'html' => view('portal.partials.noel-leaderboard-content', compact('noelLeaderboard'))->render(),
            'next_refresh_at' => $noelLeaderboard['next_refresh_at'],
            'refresh_after' => max(1, $noelLeaderboard['next_refresh_at'] - now()->timestamp),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function faq()
    {
        return view('portal.faq', ['faqs' => $this->guides->faqs()]);
    }

    public function downloads()
    {
        $downloads = app(\App\Services\DownloadCatalog::class)->all();
        return view('portal.downloads', compact('downloads'));
    }

    public function sitemap()
    {
        return response()->view('portal.sitemap', ['articles' => $this->guides->all()])->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
