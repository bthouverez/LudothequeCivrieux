<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    /** @use HasFactory<\Database\Factories\GameFactory> */
    use HasFactory;

    protected $guarded = [];

    public function copies()
    {
        return $this->hasMany(Copy::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
