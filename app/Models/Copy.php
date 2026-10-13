<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Copy extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'purchase_price' => 'float',
        ];
    }

    public function loans()
    {
        return $this->belongsToMany(Loan::class, 'copy_loan');
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function isAvailable() : bool
    {
        return !$this->loans()->whereNull('returned_at')->exists();
    }

    public function activeLoan() : ?Loan
    {
        return $this->loans()->whereNull('returned_at')->first();
    }
}
