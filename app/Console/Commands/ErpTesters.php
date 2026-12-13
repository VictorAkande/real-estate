<?php

namespace App\Console\Commands;

use App\Models\Erp\Staff;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Creates one account per ERP role, each with a strong random password that
 * is shown once. Roles listed in erp.role_emails get that real email; the
 * rest get tester.<role>@<domain>. Every account must choose its own password
 * at first sign-in; running the command again resets only accounts that have
 * not done so yet. --password gives them all that one password instead (the
 * deploy hook uses ERP_TESTER_PASSWORD). --remove deletes the tester.* accounts.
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

        if ($shared !== '' && strlen($shared) < 8) {
            $this->error('The tester password must be at least 8 characters.');

            return self::FAILURE;
        }

        $rows = [];

        $roleEmails = config('erp.role_emails', []);

        foreach (Staff::roles() as $role => $label) {
            $testerEmail = 'tester.'.str_replace('_', '-', $role).'@'.$domain;
            $isReal = isset($roleEmails[$role]);
            $email = $isReal ? $roleEmails[$role] : $testerEmail;

            $staff = Staff::where('email', $email)->first();
            $handedOver = false;

            // A role that now has a real email takes over its old tester account, keeping its data.
            if (! $staff && $isReal) {
                $staff = Staff::where('email', $testerEmail)->first();
                $handedOver = $staff !== null;
            }

            // Never overwrite a password the owner chose themselves.
            if ($staff && ! $handedOver && ! $staff->must_change_password) {
                $rows[] = [$label, $email, '(kept: owner set their own)'];

                continue;
            }

            $password = $shared !== '' ? $shared : Str::password(14, symbols: false);
            $staff ??= new Staff;

            if (! $staff->exists || $handedOver || ! $isReal) {
                $staff->fill([
                    'name' => $isReal ? $label : "Tester {$label}",
                    'job_title' => $isReal ? $label : "{$label} (test account)",
                ]);
            }

            $staff->fill([
                'email' => $email,
                'role' => $role,
                'password' => $password,
                'must_change_password' => true,
                'is_active' => true,
            ])->save();

            $rows[] = [$label, $email, $password];
        }

        $this->table(['Role', 'Email', 'Password'], $rows);
        $this->warn('Passwords are shown only now. Each person must choose their own at first sign-in; after that this command leaves their password alone.');
        $this->line('Sign in at '.route('erp.login').'. Remove the testers with: php artisan erp:testers --remove');

        return self::SUCCESS;
    }
}
