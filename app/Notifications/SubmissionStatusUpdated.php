<?php

namespace App\Notifications;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubmissionStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(public readonly Submission $submission) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $statusLabel = str_replace('_', ' ', $this->submission->status->value);

        $mail = (new MailMessage)
            ->subject("Submission {$this->submission->paper_code}: Status updated to {$statusLabel}")
            ->greeting("Dear Author,")
            ->line("Your manuscript \"{$this->submission->title}\" ({$this->submission->paper_code}) has been updated to: **{$statusLabel}**.");

        if ($this->submission->status->value === 'published' && $this->submission->publication) {
            $mail->line("Your paper is now published with DOI: {$this->submission->publication->doi}");
        }

        return $mail->line('Thank you for publishing with CAMNOI.');
    }
}
