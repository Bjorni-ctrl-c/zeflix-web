<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Film;
use App\Models\FilmReport;
use App\Models\FilmReview;
use App\Models\Genre;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'films' => Film::count(),
            'users' => User::count(),
            'active' => Subscription::where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->distinct('user_id')->count('user_id'),
            'revenue' => Transaction::where('status', 'paid')->sum('amount'),
            'recent' => Transaction::with('user')->latest()->take(10)->get(),
            'recentLogs' => AuditLog::with('user')->latest()->take(5)->get(),
        ]);
    }

    public function index()
    {
        $q = Film::latest();
        if (Schema::hasTable('film_genre')) {
            $q->with('genres');
        }

        return view('admin.films', ['films' => $q->get()]);
    }

    public function create()
    {
        return view('admin.film-form', ['film' => new Film(['access' => 'premium', 'status' => 'draft', 'video_provider' => 'youtube']), 'genres' => Genre::orderBy('name')->get()]);
    }

    public function edit(Film $film)
    {
        if (Schema::hasTable('film_genre')) {
            $film->load('genres');
        }

        return view('admin.film-form', ['film' => $film, 'genres' => Genre::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $payload = $this->data($r);
        $genreNames = $payload['__genre_names'] ?? [];
        unset($payload['__genre_names']);

        try {
            $film = Film::create($payload);
            $genreSynced = $this->syncGenres($film, $genreNames);
            if ($film->is_featured) {
                Film::where('id', '!=', $film->id)->where('is_featured', true)->update(['is_featured' => false]);
            }
            AuditLog::record('FILM_CREATE', "Menerbitkan film baru '{$film->title}' (status: {$film->status})");

            if (! $genreSynced && count($genreNames) > 1) {
                return redirect()->route('admin.films.index')->with('err', 'Film disimpan, tetapi tabel multi-genre belum dimigrasi. Buka /up/migrate?secret=zeflixrahasia123 terlebih dahulu.');
            }

            return redirect()->route('admin.films.index')->with('ok', 'Film disimpan.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Film store failed: '.$e->getMessage());

            return back()->withInput()->with('err', 'Gagal menyimpan film: '.$e->getMessage());
        }
    }

    public function update(Request $r, Film $film)
    {
        $payload = $this->data($r, $film);
        $genreNames = $payload['__genre_names'] ?? [];
        unset($payload['__genre_names']);

        try {
            $film->update($payload);
            $genreSynced = $this->syncGenres($film, $genreNames);
            if ($film->is_featured) {
                Film::where('id', '!=', $film->id)->where('is_featured', true)->update(['is_featured' => false]);
            }
            AuditLog::record('FILM_UPDATE', "Memperbarui film '{$film->title}' (status: {$film->status})");

            if (! $genreSynced && count($genreNames) > 1) {
                return redirect()->route('admin.films.index')->with('err', 'Film diperbarui, tetapi hanya 1 genre tersimpan karena tabel multi-genre belum dimigrasi. Buka /up/migrate?secret=zeflixrahasia123 terlebih dahulu.');
            }

            return redirect()->route('admin.films.index')->with('ok', 'Film diperbarui.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Film update failed: '.$e->getMessage());

            return back()->withInput()->with('err', 'Gagal memperbarui film: '.$e->getMessage());
        }
    }

    public function destroy(Film $film)
    {
        $title = $film->title;
        $film->delete();
        AuditLog::record('FILM_DELETE', "Menghapus film '{$title}'");

        return redirect()->route('admin.films.index')->with('ok', 'Film dihapus.');
    }

    public function transactions()
    {
        return view('admin.transactions', ['rows' => Transaction::with('user')->latest()->paginate(30)]);
    }

    public function users()
    {
        return view('admin.users', ['rows' => User::latest()->paginate(30)]);
    }

    public function auditLogs()
    {
        return view('admin.audit-logs', ['rows' => AuditLog::with('user')->latest()->paginate(30)]);
    }

    public function reports()
    {
        $rows = Schema::hasTable('film_reports')
            ? FilmReport::with(['film', 'user'])->latest()->paginate(30)
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 30);

        return view('admin.reports', ['rows' => $rows]);
    }

    public function resolveReport(FilmReport $report)
    {
        try {
            $report->update(['status' => 'resolved']);
            AuditLog::record('REPORT_RESOLVE', "Menandai laporan #{$report->id} selesai");

            return back()->with('ok', 'Laporan ditandai selesai.');
        } catch (\Throwable $e) {
            return back()->with('err', 'Gagal memperbarui laporan: '.$e->getMessage());
        }
    }

    public function destroyReport(FilmReport $report)
    {
        try {
            $id = $report->id;
            $report->delete();
            AuditLog::record('REPORT_DELETE', "Menghapus laporan #{$id}");

            return back()->with('ok', 'Laporan dihapus.');
        } catch (\Throwable $e) {
            return back()->with('err', 'Gagal menghapus laporan: '.$e->getMessage());
        }
    }

    public function reviews()
    {
        $rows = Schema::hasTable('film_reviews')
            ? FilmReview::with(['film', 'user'])->latest()->paginate(30)
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 30);

        return view('admin.reviews', ['rows' => $rows]);
    }

    public function updateReview(Request $r, FilmReview $review)
    {
        $d = $r->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:600',
        ], [
            'rating.required' => 'Rating wajib diisi.',
            'rating.min' => 'Rating minimal 1.',
            'rating.max' => 'Rating maksimal 5.',
            'comment.max' => 'Komentar maksimal 600 karakter.',
        ]);

        try {
            $review->update([
                'rating' => (int) $d['rating'],
                'comment' => filled($d['comment'] ?? null) ? trim($d['comment']) : null,
            ]);
            AuditLog::record('REVIEW_UPDATE', "Memperbarui ulasan #{$review->id}");

            return back()->with('ok', 'Ulasan diperbarui.');
        } catch (\Throwable $e) {
            return back()->with('err', 'Gagal memperbarui ulasan: '.$e->getMessage());
        }
    }

    public function destroyReview(FilmReview $review)
    {
        try {
            $id = $review->id;
            $review->delete();
            AuditLog::record('REVIEW_DELETE', "Menghapus ulasan #{$id}");

            return back()->with('ok', 'Ulasan dihapus.');
        } catch (\Throwable $e) {
            return back()->with('err', 'Gagal menghapus ulasan: '.$e->getMessage());
        }
    }

    private function data(Request $r, ?Film $film = null): array
    {
        $d = $r->validate([
            'title' => 'required|max:150',
            'synopsis' => 'required',
            'poster_url' => 'nullable|url|max:500',
            'poster_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|extensions:jpg,jpeg,png,webp|max:4096',
            'genre' => 'nullable|string|max:80|exists:genres,name',
            'genres' => 'nullable|array',
            'genres.*' => 'string|max:80|exists:genres,name',
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
            'duration_hours' => 'nullable|integer|min:0|max:24',
            'duration_minutes_part' => 'nullable|integer|min:0|max:1440',
            'duration_seconds' => 'nullable|integer|min:0|max:3599',
            'access' => 'required|in:free,premium',
            'status' => 'required|in:draft,published,hidden,archived',
            'video_provider' => 'required|in:youtube,mp4,hls,r2',
            'video_ref' => 'nullable|required_if:status,published|string|max:500',
            'rights_note' => 'nullable|required_if:status,published|string',
        ], [
            'title.required' => 'Judul film wajib diisi.',
            'title.max' => 'Judul film maksimal 150 karakter.',
            'synopsis.required' => 'Sinopsis film wajib diisi.',
            'poster_url.url' => 'URL poster harus berupa tautan lengkap yang valid (diawali https:// atau http://).',
            'poster_file.image' => 'File poster harus berupa gambar.',
            'poster_file.mimes' => 'Format poster harus JPG, PNG, atau WebP.',
            'poster_file.max' => 'Ukuran file poster maksimal 4 MB.',
            'genre.exists' => 'Genre yang dipilih tidak ditemukan.',
            'genres.*.exists' => 'Salah satu genre yang dipilih tidak ditemukan.',
            'duration_hours.integer' => 'Jam harus berupa angka.',
            'duration_hours.max' => 'Durasi jam maksimal 24.',
            'duration_minutes_part.max' => 'Menit maksimal 1440.',
            'duration_seconds.max' => 'Detik maksimal 3599.',
            'video_ref.required_if' => 'ID atau URL video wajib diisi jika status Published.',
            'rights_note.required_if' => 'Catatan hak penggunaan wajib diisi jika status Published.',
        ]);

        $selectedGenres = $r->has('genres')
            ? array_values(array_unique(array_filter($d['genres'] ?? [])))
            : (filled($d['genre'] ?? null) ? [$d['genre']] : []);
        $d['genre'] = $selectedGenres[0] ?? null;
        $d['__genre_names'] = $selectedGenres;
        unset($d['genres']);

        $secs = (int) ($d['duration_seconds'] ?? 0);
        if ($r->hasAny(['duration_hours', 'duration_minutes_part'])) {
            $mins = ((int) ($d['duration_hours'] ?? 0) * 60) + (int) ($d['duration_minutes_part'] ?? 0);
        } else {
            $mins = (int) ($d['duration_minutes'] ?? 0);
        }
        $mins += intdiv($secs, 60);
        $d['duration_minutes'] = min($mins, 1440);
        $secs = $secs % 60;
        unset($d['duration_hours'], $d['duration_minutes_part']);

        $d['is_featured'] = $r->boolean('is_featured');
        if (Schema::hasColumn('films', 'duration_seconds')) {
            $d['duration_seconds'] = $secs;
        } else {
            unset($d['duration_seconds']);
        }
        if ($d['video_provider'] === 'youtube' && filled($d['video_ref'])) {
            $youtubeVideoId = Film::extractYoutubeVideoId($d['video_ref']);

            if ($youtubeVideoId === null) {
                throw ValidationException::withMessages([
                    'video_ref' => 'Masukkan ID YouTube 11 karakter atau URL YouTube yang valid.',
                ]);
            }

            $d['video_ref'] = $youtubeVideoId;
        }
        $posterFile = $r->file('poster_file');
        unset($d['poster_file']);
        if ($posterFile) {
            $posterDisk = filled(config('filesystems.disks.r2-posters.bucket')) ? 'r2-posters' : 'public';
            $posterPath = $posterFile->store('posters', $posterDisk);

            if ($posterPath === false) {
                throw new \RuntimeException('Unable to store uploaded poster.');
            }

            $d['poster_url'] = $posterDisk === 'public' ? 'local:'.$posterPath : $posterPath;
        } elseif (blank($d['poster_url'])) {
            $d['poster_url'] = $film?->poster_url;
        }
        $d['slug'] = $film?->slug ?? Str::slug($d['title']).'-'.Str::lower(Str::random(4));
        if ($d['status'] === 'published' && ! $film?->published_at) {
            $d['published_at'] = now();
        }

        return $d;
    }

    private function syncGenres(Film $film, array $genreNames): bool
    {
        if (! Schema::hasTable('film_genre')) {
            return false;
        }

        $ids = empty($genreNames)
            ? []
            : Genre::whereIn('name', $genreNames)->pluck('id')->all();

        $film->genres()->sync($ids);

        return true;
    }
}
