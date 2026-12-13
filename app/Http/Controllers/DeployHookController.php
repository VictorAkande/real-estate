<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Called by the GitHub deploy right after the FTP upload, because the host
 * gives the workflow no shell. Runs pending migrations and, when
 * ERP_TESTER_PASSWORD is set, creates or resets the ERP tester accounts.
 *
 * Needs DEPLOY_TOKEN in the server's .env and the same value in the
 * X-Deploy-Token header; otherwise it answers 404.
 */
class DeployHookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) config('app.deploy_token');

        abort_if($token === '' || ! hash_equals($token, (string) $request->header('X-Deploy-Token')), 404);

        $migrateExit = Artisan::call('migrate', ['--force' => true]);
        $result = [
            'migrate' => $migrateExit === 0 ? 'ok' : 'failed',
            'migrate_output' => trim(Artisan::output()),
        ];

        $password = (string) config('erp.tester_password');

        if ($migrateExit !== 0) {
            $result['testers'] = 'skipped: migrations failed';
        } elseif ($password === '') {
            $result['testers'] = 'skipped: ERP_TESTER_PASSWORD is not set';
        } else {
            // The command's output lists the password, so it is not returned here.
            $result['testers'] = Artisan::call('erp:testers', ['--password' => $password]) === 0
                ? 'ok: one account per role (real emails from erp.role_emails, else tester.<role>@worlden.test); only accounts still on the starting password were reset'
                : 'failed: ERP_TESTER_PASSWORD must be at least 8 characters';
        }

        $ok = $migrateExit === 0 && ! str_starts_with($result['testers'], 'failed');

        return response()->json($result, $ok ? 200 : 500);
    }
}
