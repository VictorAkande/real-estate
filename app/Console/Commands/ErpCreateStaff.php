<?php

namespace App\Console\Commands;

use App\Models\Erp\Staff;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Creates an ERP staff account from the command line. Use it once to create
 * the Managing Director's account; the MD then creates everyone else in the ERP.
 */
class ErpCreateStaff extends Command
{
    protected $signature = 'erp:create-staff {--role=md : One of the roles in config/erp.php}';

    protected $description = 'Create a Worlden Settlers ERP staff account (e.g. the first Managing Director login)';

    public function handle(): int
    {
        $role = $this->option('role');

        $data = [
            'name' => $this->ask('Full name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (at least 8 characters)'),
            'role' => $role,
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('erp_staff', 'email')],
            'password' => ['required', Password::min(8)],
            'role' => ['required', Rule::in(array_keys(Staff::roles()))],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $staff = Staff::create([...$data, 'is_active' => true]);

        $this->info("Created {$staff->roleLabel()} account for {$staff->email}. Sign in at ".route('erp.login'));

        return self::SUCCESS;
    }
}
