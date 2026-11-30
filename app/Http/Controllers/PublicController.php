<?php

namespace App\Http\Controllers;

use App\Models\Film;
use App\Models\FilmReport;
use App\Models\FilmReview;
use App\Models\Genre;
use App\Models\WatchProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PublicController extends Controller
{
    private array $tableExists = [];

    private function hasTable(string $table): bool
    {
        return $this->tableExists[$table] ??= Schema::hasTable($table);
    }

    public function home(Request $r)
    {
        $user = $r->user();
        $isSubscriber = $user && ($user->isAdmin() || $user->hasActiveSubscription());

        $featured = null;
        $continueWatching = collect();
        $watchlistFilms = collect();
        $top10 = collect();
        $topRated = collect();
        $trending = collect();
        $genresWithFilms = collect();
        $freeFilms = collect();
        $hasReviewsTable = $this->hasTable('film_reviews');
        $hasGenreTable = $this->hasTable('film_genre');

        if ($user) {
            // All logged-in users can see free films; subscribers see everything
            $baseQuery = Film::published()
                ->with(['watchProgresses' => fn ($wp) => $wp->where('user_id', $user->id)]);
            if ($hasGenreTable) {
                $baseQuery->with('genres');
            }
            if ($hasReviewsTable) {
                $baseQuery->withCount('reviews')->withAvg('reviews', 'rating');
            }
            $allPublished = $baseQuery->get();

            $featured = $allPublished->firstWhere('is_featured', true)
                ?? $allPublished->sortByDesc('published_at')->first();

            $top10 = $allPublished
                ->sort(fn ($a, $b) => ($b->views_count <=> $a->views_count) ?: ($b->match_rate <=> $a->match_rate))
                ->take(10)
                ->values();

            if ($hasReviewsTable) {
                $topRated = $allPublished
                    ->filter(fn ($f) => ($f->reviews_count ?? 0) > 0)
                    ->sortByDesc(fn ($f) => (($f->reviews_avg_rating ?? 0) * 1000) + ($f->reviews_count ?? 0))
                    ->take(10)
                    ->values();
            }

            $trending = $allPublished->sortByDesc('published_at')->take(10)->values();

            // Free films row — always visible to logged-in users
            $freeFilms = $allPublished->where('access', 'free')->take(10);

            if ($isSubscriber) {
                // Continue Watching
                $continueWatching = WatchProgress::where('user_id', $user->id)
                    ->where('progress_percent', '<', 95)
                    ->with($hasGenreTable ? 'film.genres' : 'film')
                    ->latest('last_watched_at')
                    ->take(6)
                    ->get()
                    ->filter(fn ($p) => $p->film && $p->film->status === 'published');

                // User's My List
                $watchlistQuery = $user->watchlistFilms()->published()
                    ->with(['watchProgresses' => fn ($wp) => $wp->where('user_id', $user->id)]);
                if ($hasGenreTable) {
                    $watchlistQuery->with('genres');
                }
                if ($hasReviewsTable) {
                    $watchlistQuery->withCount('reviews')->withAvg('reviews', 'rating');
                }
                $watchlistFilms = $watchlistQuery->latest()->take(10)->get();
            }

            // Group films by genre for Netflix rows
            $genres = Genre::orderBy('name')->pluck('name');
            foreach ($genres as $genreName) {
                $genreFilms = $allPublished
                    ->filter(fn ($f) => $f->hasGenre($genreName) && ($isSubscriber || $f->access === 'free'))
                    ->take(8);
                if ($genreFilms->isNotEmpty()) {
                    $genresWithFilms->put($genreName, $genreFilms);
                }
            }
        }

        $watchlistIds = $user ? $user->watchlistFilms()->pluck('films.id')->all() : [];

        return view('home', [
            'canBrowseCatalog' => (bool) $user,
            'isSubscriber' => $isSubscriber ?? false,
            'featured' => $featured,
            'top10' => $top10,
            'topRated' => $topRated,
            'continueWatching' => $continueWatching,
            'watchlistFilms' => $watchlistFilms,
            'trending' => $trending,
            'freeFilms' => $freeFilms,
            'genresWithFilms' => $genresWithFilms,
            'watchlistIds' => $watchlistIds,
        ]);
    }

    public function catalog(Request $r)
    {
        $user = $r->user();
        $hasGenreTable = $this->hasTable('film_genre');
        $q = Film::published();
        if ($user) {
            $q->with(['watchProgresses' => fn ($wp) => $wp->where('user_id', $user->id)]);
        }
        if ($hasGenreTable) {
            $q->with('genres');
        }

        if ($r->filled('q')) {
            $keyword = mb_strtolower(trim($r->input('q')));
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $q->whereRaw('LOWER(title) LIKE ?', ["%{$escaped}%"]);
        }

        if ($r->filled('genre')) {
            $genreFilter = $r->genre;
            if ($hasGenreTable) {
                $q->where(function ($sub) use ($genreFilter) {
                    $sub->where('genre', $genreFilter)
                        ->orWhereHas('genres', fn ($g) => $g->where('name', $genreFilter));
                });
            } else {
                $q->where('genre', $genreFilter);
            }
        }

        $hasReviewsTable = $this->hasTable('film_reviews');
        if ($hasReviewsTable) {
            $q->withCount('reviews')->withAvg('reviews', 'rating');
        }

        $sort = $r->input('sort', 'latest');
        if ($sort === 'popular') {
            $q->orderByDesc('views_count')->orderByDesc('match_rate');
        } elseif ($sort === 'match') {
            $q->orderByDesc('match_rate');
        } else {
            $q->latest('published_at');
        }

        $films = $q->get();
        if ($sort === 'top_rated' && $hasReviewsTable) {
            $films = $films->sortByDesc(
                fn ($f) => (($f->reviews_count ?? 0) > 0 ? 1 : 0) * 100000
                    + (($f->reviews_avg_rating ?? 0) * 1000)
                    + ($f->reviews_count ?? 0)
            )->values();
        }
        $genres = Genre::orderBy('name')->pluck('name');
        $watchlistIds = $user ? $user->watchlistFilms()->pluck('films.id')->all() : [];

        return view('catalog', [
            'films' => $films,
            'genres' => $genres,
            'watchlistIds' => $watchlistIds,
            'searchQuery' => $r->input('q', ''),
            'currentGenre' => $r->input('genre', ''),
            'currentSort' => $sort,
        ]);
    }

    public function watchlist(Request $r)
    {
        $user = $r->user();
        $q = $user->watchlistFilms()->published()
            ->with(['watchProgresses' => fn ($wp) => $wp->where('user_id', $user->id)]);
        if ($this->hasTable('film_genre')) {
            $q->with('genres');
        }
        if ($this->hasTable('film_reviews')) {
            $q->withCount('reviews')->withAvg('reviews', 'rating');
        }
        $films = $q->latest()->get();
        $watchlistIds = $films->pluck('id')->all();

        return view('watchlist', [
            'films' => $films,
            'watchlistIds' => $watchlistIds,
        ]);
    }

    public function toggleWatchlist(Film $film, Request $r)
    {
        $user = $r->user();
        abort_unless($user, 401);

        $exists = $user->isInWatchlist($film);
        if ($exists) {
            $user->watchlistFilms()->detach($film->id);
            $inList = false;
            $msg = "'{$film->title}' dihapus dari Daftar Saya.";
        } else {
            $user->watchlistFilms()->attach($film->id);
            $inList = true;
            $msg = "'{$film->title}' ditambahkan ke Daftar Saya.";
        }

        if ($r->wantsJson() || $r->ajax()) {
            return response()->json([
                'status' => 'ok',
                'in_watchlist' => $inList,
                'count' => $user->watchlistFilms()->count(),
                'message' => $msg,
            ]);
        }

        return back()->with('ok', $msg);
    }

    public function updateProgress(Film $film, Request $r): JsonResponse
    {
        $user = $r->user();
        abort_unless($user, 401);

        $validated = $r->validate([
            'progress_percent' => 'required|integer|min:0|max:100',
            'seconds' => 'nullable|integer|min:0',
            'duration' => 'nullable|integer|min:0',
        ]);

        $progress = WatchProgress::updateOrCreate(
            ['user_id' => $user->id, 'film_id' => $film->id],
            [
                'progress_percent' => $validated['progress_percent'],
                'seconds' => $validated['seconds'] ?? 0,
                'duration_seconds' => $validated['duration'] ?? 0,
                'last_watched_at' => now(),
            ]
        );

        $film->increment('views_count');

        return response()->json(['status' => 'ok', 'progress' => $progress->progress_percent]);
    }

    public function quickView(Film $film, Request $r): JsonResponse
    {
        abort_unless($film->status === 'published' || $r->user()?->isAdmin(), 404);

        $user = $r->user();
        $canWatch = $film->canBeWatchedBy($user);
        $inWatchlist = $user ? $user->isInWatchlist($film) : false;

        return response()->json([
            'id' => $film->id,
            'title' => $film->title,
            'slug' => $film->slug,
            'synopsis' => $film->synopsis,
            'genre' => $film->genreNames() ?: 'Film',
            'duration' => $film->formattedDuration(),
            'access' => $film->access,
            'match_rate' => $film->match_rate ?? 95,
            'age_rating' => $film->age_rating ?? '13+',
            'quality' => $film->quality ?? '4K',
            'poster_url' => $film->posterImageUrl(),
            'can_watch' => $canWatch,
            'in_watchlist' => $inWatchlist,
            'watch_url' => route('watch', $film),
            'detail_url' => route('film', $film),
            'checkout_url' => route('checkout.page'),
        ]);
    }

    public function show(Film $film, Request $r)
    {
        abort_unless($film->status === 'published' || $r->user()?->isAdmin(), 404);

        $hasGenreTable = $this->hasTable('film_genre');
        if ($hasGenreTable) {
            $film->load('genres');
        }

        $user = $r->user();
        $inWatchlist = $user ? $user->isInWatchlist($film) : false;
        $progress = $user ? $user->getWatchProgress($film) : null;
        $similarQuery = Film::published()->where('id', '!=', $film->id);
        if ($user) {
            $similarQuery->with(['watchProgresses' => fn ($wp) => $wp->where('user_id', $user->id)]);
        }
        if ($hasGenreTable) {
            $similarQuery->with('genres');
            $genreIds = $film->genres->pluck('id')->all();
            if (! empty($genreIds)) {
                $similarQuery->whereHas('genres', fn ($g) => $g->whereIn('genres.id', $genreIds));
            } else {
                $similarQuery->where('genre', $film->genre);
            }
        } else {
            $similarQuery->where('genre', $film->genre);
        }
        $similar = $similarQuery->take(6)->get();

        if ($similar->isEmpty()) {
            $fallbackQuery = Film::published()->where('id', '!=', $film->id);
            if ($user) {
                $fallbackQuery->with(['watchProgresses' => fn ($wp) => $wp->where('user_id', $user->id)]);
            }
            if ($hasGenreTable) {
                $fallbackQuery->with('genres');
            }
            $similar = $fallbackQuery->take(6)->get();
        }

        $watchlistIds = $user ? $user->watchlistFilms()->pluck('films.id')->all() : [];

        return view('film', array_merge([
            'film' => $film,
            'can' => $film->canBeWatchedBy($user),
            'inWatchlist' => $inWatchlist,
            'progress' => $progress,
            'similar' => $similar,
            'watchlistIds' => $watchlistIds,
        ], $this->reviewDataFor($film, $user)));
    }

    public function watch(Film $film, Request $r)
    {
        abort_unless($film->status === 'published' || $r->user()?->isAdmin(), 404);
        if (! $film->canBeWatchedBy($r->user())) {
            return redirect()->route('film', $film)->with('err', 'Film ini khusus pelanggan aktif.');
        }

        if (Schema::hasTable('film_genre')) {
            $film->load('genres');
        }

        $user = $r->user();
        $progress = $user ? $user->getWatchProgress($film) : null;

        return view('watch', array_merge([
            'film' => $film,
            'progress' => $progress,
        ], $this->reviewDataFor($film, $user)));
    }

    private function reviewDataFor(Film $film, ?\App\Models\User $user): array
    {
        if (! Schema::hasTable('film_reviews')) {
            return ['reviews' => collect(), 'avgRating' => null, 'reviewCount' => 0, 'userReview' => null];
        }

        $reviewCount = $film->reviews()->count();

        return [
            'reviews' => $film->reviews()->with('user')->latest()->take(50)->get(),
            'reviewCount' => $reviewCount,
            'avgRating' => $reviewCount > 0 ? round((float) $film->reviews()->avg('rating'), 1) : null,
            'userReview' => $user ? $film->reviews()->where('user_id', $user->id)->first() : null,
        ];
    }

    public function account(Request $r)
    {
        $u = $r->user();

        return view('account', [
            'active' => $u->hasActiveSubscription(),
            'until' => $u->activeUntil(),
            'transactions' => $u->transactions()->latest()->take(10)->get(),
            'watchlistCount' => $u->watchlistFilms()->count(),
            'watchedCount' => $u->watchProgresses()->count(),
        ]);
    }

    public function reportFilm(Request $r, Film $film)
    {
        abort_unless($film->status === 'published' || $r->user()?->isAdmin(), 404);
        $d = $r->validate([
            'category' => 'required|in:broken,audio,subtitle,feedback',
            'message' => 'required|string|min:5|max:500',
        ], [
            'category.required' => 'Pilih kategori laporan atau masukan.',
            'message.required' => 'Tuliskan keterangan atau ulasan Anda.',
            'message.min' => 'Keterangan minimal 5 karakter.',
            'message.max' => 'Keterangan maksimal 500 karakter.',
        ]);

        try {
            FilmReport::create([
                'film_id' => $film->id,
                'user_id' => $r->user()->id,
                'category' => $d['category'],
                'message' => trim($d['message']),
                'status' => 'open',
            ]);

            return back()->with('ok', 'Terima kasih! Laporan / ulasan Anda sudah diterima tim Zeflix.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Report save failed: '.$e->getMessage());

            return back()->withInput()->with('err', 'Gagal mengirim laporan. Silakan coba lagi.');
        }
    }

    public function reviewFilm(Request $r, Film $film)
    {
        abort_unless($film->status === 'published' || $r->user()?->isAdmin(), 404);
        $d = $r->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:600',
        ], [
            'rating.required' => 'Pilih rating bintang 1 sampai 5.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'comment.max' => 'Ulasan maksimal 600 karakter.',
        ]);

        try {
            FilmReview::updateOrCreate(
                ['film_id' => $film->id, 'user_id' => $r->user()->id],
                ['rating' => (int) $d['rating'], 'comment' => filled($d['comment'] ?? null) ? trim($d['comment']) : null]
            );

            return back()->with('ok', 'Terima kasih! Rating & ulasan Anda berhasil disimpan.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Review save failed: '.$e->getMessage());

            return back()->withInput()->with('err', 'Gagal menyimpan rating & ulasan. Silakan coba lagi.');
        }
    }
}
