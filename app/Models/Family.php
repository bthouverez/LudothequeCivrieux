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

    public function activeLoans()
    {
        return $this->loans()->whereNull('returned_at')->orderByDesc('started_at');
    }

    public function pastLoans()
    {
        return $this->loans()->whereNotNull('returned_at')->orderByDesc('started_at');
    }

    /**
     * Quota d'emprunt simultané : nombre d'enfants + 1.
     */
    public function loanQuota(): int
    {
        return ($this->nb_children ?? 0) + 1;
    }

    /**
     * Nombre d'exemplaires actuellement empruntés (prêts non rendus).
     */
    public function activeCopiesCount(): int
    {
        return $this->loans()->whereNull('returned_at')->withCount('copies')->get()->sum('copies_count');
    }
}
