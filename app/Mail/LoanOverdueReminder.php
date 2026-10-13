<?php

namespace App\Mail;

use App\Models\Loan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoanOverdueReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Loan $loan) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Ludothèque : un jeu est à rendre',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.loan-overdue-reminder',
            with: [
                'familyName' => $this->loan->family->name,
                'gameTitles' => $this->loan->copies->map(fn ($copy) => $copy->game?->title)->filter()->values(),
                'limitAt' => $this->loan->limit_at,
            ],
        );
    }
}
