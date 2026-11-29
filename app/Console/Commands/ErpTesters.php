<?php

namespace App\Console\Commands;

use App\Models\Erp\Staff;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Creates one tester account per ERP role, each with a strong random password
 * that is shown once. Run it again to reset the testers' passwords, and with
 * --remove to delete them when testing is done. --password gives every tester
 * that one password instead (the deploy hook uses ERP_TESTER_PASSWORD).
 */
class ErpTesters extends Command
{
    protected $signature = 'erp:testers
        {--domain=worlden.test : Email domain for the tester accounts}
        {--password= : Give every tester this password instead of random ones}
        {--remove : Delete all tester accounts instead of creating them}';

    protected $description = 'Create (or remove) one Worlden Settlers ERP tester account per role';

    public function handle(): int
    {
        $domain = ltrim((string) $this->option('domain'), '@');

        $testers = Staff::where('email', 'like', 'tester.%@'.$domain);

        if ($this->option('remove')) {
            $count = (clone $testers)->count();

            if ($count === 0) {
                $this->info('There are no tester accounts to remove.');

                return self::SUCCESS;
            }

            if (! $this->confirm("Delete {$count} tester accounts ending in @{$domain}? Their attendance, reports and queries are deleted too.", true)) {
                return self::FAILURE;
            }

            (clone $testers)->each(fn (Staff $staff) => $staff->delete());
            $this->info("Removed {$count} tester accounts.");

            return self::SUCCESS;
        }

        $shared = (string) $this->option('password');

        if ($shared !== '' && strlen($shared) < 10) {
            $this->error('The tester password must be at least 10 characters.');

            return self::FAILURE;
        }

        $rows = [];

        foreach (Staff::roles() as $role => $label) {
            $email = 'tester.'.str_replace('_', '-', $role).'@'.$domain;
            $password = $shared !== '' ? $shared : Str::password(14, symbols: false);

            $staff = Staff::firstOrNew(['email' => $email]);
            $staff->fill([
                'name' => "Tester {$label}",
                'role' => $role,
                'password' => $password,
                'is_active' => true,
                'job_title' => "{$label} (test account)",
            ])->save();

            $rows[] = [$label, $email, $password];
        }

        $this->table(['Role', 'Email', 'Password'], $rows);
        $this->warn('Passwords are shown only now. Run this command again to set new ones.');
        $this->line('Sign in at '.route('erp.login').'. Remove the testers with: php artisan erp:testers --remove');

        return self::SUCCESS;
    }
}
