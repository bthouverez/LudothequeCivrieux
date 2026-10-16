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

    /**
     * Accepts either the short number typed by hand (e.g. "526") or the full
     * "LUDO-XXXX" code sent by the barcode scanner.
     */
    public static function normalizeBarcode(string $barcode): string
    {
        $barcode = trim($barcode);

        if (preg_match('/^LUDO-\d+$/i', $barcode)) {
            return strtoupper($barcode);
        }

        if (preg_match('/^\d{1,4}$/', $barcode)) {
            return 'LUDO-'.str_pad($barcode, 4, '0', STR_PAD_LEFT);
        }

        return $barcode;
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
