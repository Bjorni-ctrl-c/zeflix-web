<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Genre extends Model
{
    protected $fillable = ['name'];

    public function films()
    {
        return $this->hasMany(Film::class, 'genre', 'name');
    }

    public function pivotFilms()
    {
        return $this->belongsToMany(Film::class, 'film_genre');
    }
}
