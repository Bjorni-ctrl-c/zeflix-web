<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FilmReport extends Model
{
    protected $guarded = [];

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            'broken' => 'Video Corrupt / Error',
            'audio' => 'Audio Bermasalah',
            'subtitle' => 'Tampilan / Subtitle',
            default => 'Ulasan / Masukan',
        };
    }
}
