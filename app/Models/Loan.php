<?php

namespace App\Models;

use App\Mail\LoanOverdueReminder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

class Loan extends Model
{
    /** @use HasFactory<\Database\Factories\LoanFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'last_reminder_sent_at' => 'datetime',
        ];
    }

    public function family()
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * The volunteer who registered the loan (null for loans that predate this).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function copies()
    {
        return $this->belongsToMany(Copy::class, 'copy_loan');
    }

    public function isOverdue(): bool
    {
        return blank($this->returned_at) && now()->greaterThan($this->limit_at);
    }

    public function sendOverdueReminderEmail(): void
    {
        Mail::to($this->family->email)->send(new LoanOverdueReminder($this));

        $this->update(['last_reminder_sent_at' => now()]);
    }
}
