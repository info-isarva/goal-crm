<?php

namespace App\Mail;

use App\Models\GoalAccountsItem;
use App\Models\GoalLoanCase;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GoalAccountsCompanyInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public GoalAccountsItem $item,
        public ?GoalLoanCase $case,
        public string $emailSubject,
        public string $bodyText,
        public string $pdfBinary,
        public string $pdfFilename,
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
            markdown: 'emails.goal-accounts-company-invoice',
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
            Attachment::fromData(fn () => $this->pdfBinary, $this->pdfFilename)
                ->withMime('application/pdf'),
        ];
    }
}
