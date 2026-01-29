<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subjectLine;
    public $messageBody;
    public $user;
    public $date;

    /**
     * Create a new message instance.
     */
    public function __construct($subjectLine, $messageBody, $user, $date)
    {
        $this->subjectLine = $subjectLine;
        $this->messageBody = $messageBody;
        $this->user = $user;
        $this->date = $date;
    }

    /**
     * Build the message.
     */
    public function build(): self
    {
        return $this->subject($this->subjectLine)
                    ->view('emails.admin_notification');
    }
}
