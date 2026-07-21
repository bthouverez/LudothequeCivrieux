<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Family extends Model
{
    /** @use HasFactory<\Database\Factories\FamilyFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'member_since' => 'date',
            'security_deposit' => 'date',
        ];
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }
}
