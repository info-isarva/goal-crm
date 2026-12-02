<?php

namespace App\Mail;

use App\Models\GoalLoanCase;
use App\Models\GoalPmsItem;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GoalPmsBankMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public GoalPmsItem $item,
        public GoalLoanCase $case,
        public string $emailSubject,
        public string $bodyText,
        public string $excelBinary,
        public string $excelFilename,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.goal-pms-bank-mail',
            with: [
                'case' => $this->case,
                'item' => $this->item,
                'bodyText' => $this->bodyText,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->excelBinary, $this->excelFilename)
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ];
    }
}
