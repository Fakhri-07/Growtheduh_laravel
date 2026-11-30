<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Faq;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Services\MembershipService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        $team = TeamMember::query()->published()->get();

        return view('pages.home', [
            'profile' => $team->firstWhere('is_featured', true) ?? $team->first(),
            'team' => $team,
            'services' => Service::query()->published()->get(),
            'articles' => Article::query()->live()->with('categories')->limit(4)->get(),
            'testimonials' => Testimonial::query()->approved()->with('doctor')->limit(6)->get(),
            'stats' => Testimonial::stats(),
            'faqs' => Faq::query()->published()->get(),
        ]);
    }

    public function about(): View
    {
        $team = TeamMember::query()->published()->get();

        return view('pages.about', [
            'profile' => $team->firstWhere('is_featured', true) ?? $team->first(),
            'team' => $team,
        ]);
    }

    public function services(): View
    {
        return view('pages.services', ['services' => Service::query()->published()->get()]);
    }

    public function service(Service $service): View
    {
        abort_unless($service->is_published, 404);

        return view('pages.service', [
            'service' => $service,
            'others' => Service::query()->published()->whereKeyNot($service->id)->limit(3)->get(),
        ]);
    }

    public function team(): View
    {
        return view('pages.team', ['team' => TeamMember::query()->published()->get()]);
    }

    public function member(TeamMember $member): View
    {
        abort_unless($member->is_published, 404);

        return view('pages.member', [
            'member' => $member,
            // Only approved reviews about the psychologist linked to this profile.
            'reviews' => Testimonial::query()->approved()->forTeamMember($member)->with('doctor')->limit(6)->get(),
        ]);
    }

    public function articles(Request $request): View
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $categorySlug = (string) $request->query('kategori', '');
        $categories = ArticleCategory::query()->orderBy('sort_order')->get();
        $activeCategory = $categories->firstWhere('slug', $categorySlug);
        $filtered = $q !== '' || $activeCategory;

        $articles = Article::query()->live()->with('categories')
            ->when($activeCategory, fn ($query) => $query->whereHas('categories', fn ($c) => $c->whereKey($activeCategory->id)))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('content', 'like', $like));
            })
            ->paginate(9, pageName: 'halaman')
            ->withQueryString();

        $featured = (! $filtered && $articles->currentPage() === 1)
            ? Article::query()->live()->where('is_featured', true)->with('categories')->first()
            : null;

        return view('pages.articles', compact('articles', 'categories', 'activeCategory', 'q', 'featured', 'filtered'));
    }

    public function article(Article $article): View
    {
        abort_unless($article->status === 'published' && $article->published_at && $article->published_at->lte(now()), 404);
        $article->load(['categories', 'author']);

        $categoryIds = $article->categories->pluck('id');
        $related = Article::query()->live()->with('categories')->whereKeyNot($article->id)
            ->when($categoryIds->isNotEmpty(), fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereIn('article_categories.id', $categoryIds)))
            ->limit(3)->get();

        // Premium-only articles: the full text is rendered only for entitled members.
        $locked = ! app(MembershipService::class)->canReadArticle(auth()->user(), $article);

        return view('pages.article', compact('article', 'related', 'locked'));
    }

    public function reviews(): View
    {
        return view('pages.reviews', [
            'testimonials' => Testimonial::query()->approved()->with('doctor')->paginate(12, pageName: 'halaman'),
            'stats' => Testimonial::stats(),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', ['faqs' => Faq::query()->published()->get()]);
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function terms(): View
    {
        return view('pages.terms');
    }

    public function sitemap(): Response
    {
        $urls = collect([
            [route('home'), '1.0'], [route('about'), '0.8'], [route('services.index'), '0.9'],
            [route('team.index'), '0.7'], [route('articles.index'), '0.8'], [route('reviews.index'), '0.6'],
            [route('contact'), '0.7'], [route('privacy'), '0.2'], [route('terms'), '0.2'],
        ])->map(fn ($u) => ['loc' => $u[0], 'priority' => $u[1], 'lastmod' => null]);

        foreach (Service::query()->published()->get() as $s) {
            $urls->push(['loc' => route('services.show', $s), 'priority' => '0.7', 'lastmod' => $s->updated_at]);
        }
        foreach (TeamMember::query()->published()->get() as $m) {
            $urls->push(['loc' => route('team.show', $m), 'priority' => '0.6', 'lastmod' => $m->updated_at]);
        }
        foreach (Article::query()->live()->get() as $a) {
            $urls->push(['loc' => route('articles.show', $a), 'priority' => '0.6', 'lastmod' => $a->updated_at]);
        }

        return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $body = "User-Agent: *\nAllow: /\nDisallow: /admin\n\nSitemap: ".route('sitemap')."\n";

        return response($body)->header('Content-Type', 'text/plain');
    }
}
