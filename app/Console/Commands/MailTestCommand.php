<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Mailable;

class MailTestCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mail:test {email : The email address to send the test to} {--mailer= : The mailer to use}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test email to verify mail configuration';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');
        $mailer = $this->option('mailer') ?: config('mail.default');

        $this->info("Sending test email to {$email} using {$mailer} mailer...");

        try {
            Mail::mailer($mailer)->to($email)->send(new class extends Mailable {
                public function build()
                {
                    return $this->subject('AutoSwap Mail Configuration Test')
                        ->markdown('emails.test', [
                            'mailer' => config('mail.default'),
                            'appName' => config('app.name'),
                            'time' => now()->format('Y-m-d H:i:s'),
                        ]);
                }
            });

            $this->info('Test email sent successfully!');
            $this->line('Check your inbox (and spam folder) for the test email.');

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Failed to send test email: ' . $e->getMessage());
            $this->line('Make sure your .env mail configuration is correct.');
            return Command::FAILURE;
        }
    }
}