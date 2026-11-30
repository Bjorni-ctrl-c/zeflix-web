<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Film extends Model
{
    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'match_rate' => 'integer',
        'views_count' => 'integer',
        'duration_minutes' => 'integer',
        'duration_seconds' => 'integer',
    ];

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }

    public function scopeFeatured($q)
    {
        return $q->where('is_featured', true);
    }

    public function watchlists(): HasMany
    {
        return $this->hasMany(Watchlist::class);
    }

    public function watchlistUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'watchlists')->withTimestamps();
    }

    public function watchProgresses(): HasMany
    {
        return $this->hasMany(WatchProgress::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(FilmReport::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(FilmReview::class);
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'film_genre')->orderBy('name');
    }

    public function genreNames(): string
    {
        if ($this->relationLoaded('genres')) {
            $names = $this->genres->pluck('name')->filter()->values();
            if ($names->isNotEmpty()) {
                return $names->implode(', ');
            }
        } elseif (self::hasGenreTable()) {
            $names = $this->genres()->pluck('name')->filter()->values();
            if ($names->isNotEmpty()) {
                return $names->implode(', ');
            }
        }

        return (string) ($this->genre ?? '');
    }

    private static ?bool $genreTableExists = null;

    private static function hasGenreTable(): bool
    {
        return self::$genreTableExists ??= Schema::hasTable('film_genre');
    }

    public function hasGenre(string $genreName): bool
    {
        if ($this->relationLoaded('genres') && $this->genres->isNotEmpty()) {
            return $this->genres->contains('name', $genreName);
        }

        return $this->genre === $genreName;
    }

    public function canBeWatchedBy(?User $user): bool
    {
        if ($this->status !== 'published' && ! ($user && $user->isAdmin())) {
            return false;
        }
        if ($this->access === 'free') {
            return true;
        }

        return $user && ($user->isAdmin() || $user->hasActiveSubscription());
    }

    /** URL video untuk pemutar. Untuk R2: URL bertanda tangan yang kedaluwarsa dalam 3 jam. */
    public function playbackUrl(): string
    {
        if ($this->video_provider !== 'r2') {
            return (string) $this->video_ref;
        }

        return Storage::disk('r2')->temporaryUrl($this->video_ref, now()->addHours(3));
    }

    public function youtubeVideoId(): ?string
    {
        return self::extractYoutubeVideoId((string) $this->video_ref);
    }

    public static function extractYoutubeVideoId(string $reference): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $reference) === 1) {
            return $reference;
        }

        $parts = parse_url($reference);
        $host = strtolower($parts['host'] ?? '');
        $allowedHosts = ['youtu.be', 'www.youtu.be', 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

        if (! in_array($host, $allowedHosts, true)) {
            return null;
        }

        parse_str($parts['query'] ?? '', $query);
        $videoId = $host === 'youtu.be'
            ? trim($parts['path'] ?? '', '/')
            : ($query['v'] ?? basename($parts['path'] ?? ''));

        return is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1
            ? $videoId
            : null;
    }

    public function posterImageUrl(): ?string
    {
        if (blank($this->poster_url)) {
            return null;
        }

        if (Str::startsWith($this->poster_url, ['https://', 'http://'])) {
            return $this->poster_url;
        }

        if (Str::startsWith($this->poster_url, 'local:')) {
            return Storage::disk('public')->url(Str::after($this->poster_url, 'local:'));
        }

        return Storage::disk('r2-posters')->temporaryUrl($this->poster_url, now()->addMinutes(30));
    }

    public function totalDurationSeconds(): int
    {
        return ((int) $this->duration_minutes * 60) + (int) ($this->duration_seconds ?? 0);
    }

    public function formattedDuration(bool $compact = false): string
    {
        $totalMinutes = (int) $this->duration_minutes;
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;
        $seconds = (int) ($this->duration_seconds ?? 0);

        if ($hours === 0 && $minutes === 0 && $seconds === 0) {
            return '';
        }

        $parts = [];
        if ($hours > 0) {
            $parts[] = $compact ? "{$hours}j" : "{$hours} jam";
        }
        if ($minutes > 0) {
            $parts[] = $compact ? "{$minutes}m" : "{$minutes} menit";
        }
        if ($seconds > 0) {
            $parts[] = $compact ? "{$seconds}d" : "{$seconds} detik";
        }

        return implode(' ', $parts);
    }
}
