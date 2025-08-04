<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class TestEmailVerification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:email-verification {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test email verification for a user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            $this->error("User with email {$email} not found.");
            return 1;
        }

        $this->info("Found user: {$user->name} ({$user->email})");
        $this->info("Email verified: " . ($user->email_verified_at ? 'Yes' : 'No'));
        
        if (!$user->email_verified_at) {
            $this->info("Sending verification email...");
            $user->sendEmailVerificationNotification();
            $this->info("Verification email sent successfully!");
        } else {
            $this->info("Email is already verified.");
        }

        return 0;
    }
} 