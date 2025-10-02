<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class CheckAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check and fix admin user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking admin user...');
        
        // Check if admin user exists
        $admin = User::where('email', 'admin@learnoncue.com')->first();
        
        if ($admin) {
            $this->info("Found user: {$admin->name} ({$admin->email}) with role: {$admin->role}");
            
            if ($admin->role !== 'admin') {
                $this->warn('User exists but role is not admin. Updating...');
                $admin->update(['role' => 'admin']);
                $this->info('Role updated to admin');
            } else {
                $this->info('Admin user is correctly configured');
            }
        } else {
            $this->error('Admin user not found');
            return 1;
        }
        
        return 0;
    }
} 