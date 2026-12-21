<?php

namespace App\Mail;

use App\Reports\WeeklyReport;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WeeklyReportMail extends Mailable
{
    public function __construct(public readonly WeeklyReport $report)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Auditoria Noturna: relatório da semana de '.$this->report->period());
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.weekly',
            text: 'emails.weekly-text',
            with: ['report' => $this->report],
        );
    }
}
