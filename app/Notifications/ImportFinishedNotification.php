<?php

namespace App\Notifications;

use App\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ImportFinishedNotification extends Notification
{
    use Queueable;

    public function __construct(public Upload $upload)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $subject = $this->upload->failed_count > 0
            ? "Import completed with {$this->upload->failed_count} error(s)"
            : 'Import completed successfully';

        return (new MailMessage)
            ->subject($subject)
            ->line("File: {$this->upload->original_filename}")
            ->line("Total rows: {$this->upload->total_rows}")
            ->line("Succeeded: {$this->upload->success_count}")
            ->line("Failed: {$this->upload->failed_count}")
            ->action('View Dashboard', url("/uploads/{$this->upload->id}"));
    }
}
