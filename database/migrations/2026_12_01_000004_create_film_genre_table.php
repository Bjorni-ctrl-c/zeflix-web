<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('film_genre')) {
            Schema::create('film_genre', function (Blueprint $table) {
                $table->id();
                $table->foreignId('film_id')->constrained()->cascadeOnDelete();
                $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
                $table->unique(['film_id', 'genre_id']);
            });
        }

        // Backfill existing single-genre column into pivot table
        $genreMap = DB::table('genres')->pluck('id', 'name');
        if ($genreMap->isNotEmpty()) {
            $films = DB::table('films')->whereNotNull('genre')->where('genre', '!=', '')->get(['id', 'genre']);
            foreach ($films as $film) {
                $genreId = $genreMap[$film->genre] ?? null;
                if ($genreId) {
                    DB::table('film_genre')->insertOrIgnore([
                        'film_id' => $film->id,
                        'genre_id' => $genreId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('film_genre');
    }
};
