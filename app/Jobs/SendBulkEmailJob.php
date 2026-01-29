<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Mail\BulkEmail;

class SendBulkEmailJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;
    public $backoff = [30, 60, 120];

    protected $email;
    protected $name;
    protected $subject;
    protected $message;

    public function __construct($email, $name, $subject, $message)
    {
        $this->email = $email;
        $this->name = $name;
        $this->subject = $subject;
        $this->message = $message;
    }

    public function handle(): void
    {
        // Check if batch has been cancelled
        if ($this->batch() && $this->batch()->cancelled()) {
            return;
        }

        Mail::to($this->email)->send(new BulkEmail(
            $this->subject,
            $this->message,
            $this->name
        ));
    }

    public function failed(\Throwable $exception): void
    {
        \Log::error("Failed to send email to {$this->email}: " . $exception->getMessage());
    }
}