<?php

namespace Database\Seeders;

use App\Models\Erp\Attendance;
use App\Models\Erp\Client;
use App\Models\Erp\Estate;
use App\Models\Erp\Material;
use App\Models\Erp\Plot;
use App\Models\Erp\Site;
use App\Models\Erp\Staff;
use App\Models\Erp\StaffQuery;
use App\Models\Erp\StaffReport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data for trying the ERP locally:
 *   php artisan db:seed --class=ErpDemoSeeder
 *
 * Creates one account per role (email <role>@demo.test, password "password"),
 * two estates with plots, and a few clients with payments. Refuses to run in
 * production so demo passwords never reach the live site.
 */
class ErpDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('ErpDemoSeeder does not run in production.');

            return;
        }

        DB::transaction(function () {
            $staff = [];
            foreach (Staff::roles() as $role => $label) {
                $staff[$role] = Staff::firstOrCreate(
                    ['email' => "{$role}@demo.test"],
                    ['name' => "Demo {$label}", 'role' => $role, 'password' => 'password', 'is_active' => true],
                );
            }
            $marketer = Staff::firstOrCreate(
                ['email' => 'marketer@demo.test'],
                ['name' => 'Tunde Marketer', 'role' => 'staff', 'password' => 'password', 'is_active' => true],
            );

            $sally = Estate::firstOrCreate(['slug' => 'sallys-court-estate'], [
                'name' => "Sally's Court Estate",
                'address' => 'Ogbomoso, Oyo State',
                'default_plot_price' => 2500000,
                'default_plot_size_sqm' => 450,
                'status' => 'active',
            ]);
            $gardens = Estate::firstOrCreate(['slug' => 'worlden-gardens'], [
                'name' => 'Worlden Gardens',
                'address' => 'Oyo Road, Ogbomoso',
                'default_plot_price' => 4000000,
                'default_plot_size_sqm' => 600,
                'status' => 'active',
            ]);

            foreach ([[$sally, 'A', 30], [$gardens, 'B', 20]] as [$estate, $prefix, $count]) {
                for ($i = 1; $i <= $count; $i++) {
                    Plot::firstOrCreate(
                        ['estate_id' => $estate->id, 'plot_number' => $prefix.$i],
                        ['size_sqm' => $estate->default_plot_size_sqm, 'price' => $estate->default_plot_price],
                    );
                }
            }

            $staff['driver']->update(['license_number' => 'OYO-123456-AA', 'license_expiry' => now()->addDays(20), 'vehicle' => 'Toyota Hilux, KSH-123-AB', 'job_title' => 'Driver']);

            $this->seedOperations($staff, $sally);

            if (Client::exists()) {
                return;
            }

            $accountant = $staff['accountant'];
            $samples = [
                ['Adaeze Okafor', $sally, 'land', 2500000, 1, 0, [2500000], $marketer, 'A1'],
                ['Ibrahim Bello', $sally, 'land', 2500000, 12, 5, [210000, 210000, 210000], $marketer, 'A2'],
                ['Funke Adeyemi', $gardens, 'building', 18000000, 24, 10, [3000000, 750000], $staff['manager'], 'B1'],
                ['Chinedu Eze', $gardens, 'land', 4000000, 6, 1, [700000], $staff['manager'], null],
            ];

            foreach ($samples as [$name, $estate, $type, $total, $months, $monthsAgo, $payments, $mkt, $plotNo]) {
                $client = Client::create([
                    'full_name' => $name,
                    'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
                    'phone' => '080'.random_int(10000000, 99999999),
                    'address' => 'Ogbomoso, Oyo State',
                    'created_by' => $staff['secretary']->id,
                ]);

                $purchase = $client->purchases()->create([
                    'estate_id' => $estate->id,
                    'property_type' => $type,
                    'total_amount' => $total,
                    'plan_months' => $months,
                    'start_date' => now()->subMonths($monthsAgo)->startOfMonth(),
                    'marketer_id' => $mkt->id,
                    'status' => 'active',
                    'created_by' => $staff['secretary']->id,
                ]);

                foreach ($payments as $i => $amount) {
                    $purchase->payments()->create([
                        'amount' => $amount,
                        'payment_date' => $purchase->start_date->copy()->addMonths($i)->addDays(3)->min(now()),
                        'method' => 'bank_transfer',
                        'bank_name' => 'Demo Bank',
                        'recorded_by' => $accountant->id,
                    ]);
                }

                if ($plotNo) {
                    $plot = Plot::where('estate_id', $estate->id)->where('plot_number', $plotNo)->first();
                    $plot->update(['purchase_id' => $purchase->id]);
                    $purchase->forceFill(['plot_id' => $plot->id, 'allocated_at' => now(), 'allocated_by' => $staff['head_admin']->id])->save();
                }
            }
        });

        $this->command?->info('ERP demo data ready. Sign in at /erp/login as md@demo.test (or <role>@demo.test) with password "password".');
    }

    private function seedOperations(array $staff, Estate $sally): void
    {
        if (Site::exists()) {
            return;
        }

        $site = Site::create(['name' => "Sally's Court Phase 1 duplexes", 'location' => 'Ogbomoso', 'estate_id' => $sally->id, 'supervisor_id' => $staff['site_supervisor']->id, 'status' => 'active']);
        $cement = Material::create(['name' => 'Cement (50kg)', 'unit' => 'bags', 'reorder_level' => 50]);
        $blocks = Material::create(['name' => '9-inch blocks', 'unit' => 'pieces', 'reorder_level' => 500]);
        $rods = Material::create(['name' => '12mm iron rods', 'unit' => 'lengths']);

        foreach ([
            [$cement, 'received', 300, 10, 'Dangote depot', null],
            [$cement, 'issued', 120, 8, 'Mason team A', 'Block 1 foundation'],
            [$cement, 'issued', 140, 3, 'Mason team B', 'Block 2 foundation'],
            [$blocks, 'received', 4000, 9, 'Adeyemi Blocks', null],
            [$blocks, 'issued', 1800, 2, 'Mason team A', 'Block 1 walls'],
            [$rods, 'received', 200, 7, 'Ibadan steel market', null],
        ] as [$material, $type, $qty, $daysAgo, $party, $purpose]) {
            $site->movements()->create([
                'material_id' => $material->id, 'type' => $type, 'quantity' => $qty,
                'movement_date' => now()->subDays($daysAgo), 'party' => $party, 'purpose' => $purpose,
                'recorded_by' => $staff['site_supervisor']->id,
            ]);
        }

        $today = Attendance::today();
        foreach (['accountant' => '08:12', 'secretary' => '08:40', 'site_supervisor' => '07:55', 'staff' => '09:25', 'driver' => '07:30'] as $role => $time) {
            Attendance::create([
                'staff_id' => $staff[$role]->id,
                'date' => $today,
                'clock_in_at' => \Illuminate\Support\Carbon::parse("{$today} {$time}", config('erp.timezone'))->utc(),
                'clock_in_via' => 'kiosk',
            ]);
        }

        $lastWeek = now(config('erp.timezone'))->startOfWeek()->subWeek()->toDateString();
        StaffReport::create(['staff_id' => $staff['staff']->id, 'week_start' => $lastWeek, 'accomplishments' => "Followed up 12 prospects for Sally's Court.\nClosed one sale (Plot A2).", 'challenges' => 'Two prospects waiting for salary.', 'next_week_plan' => 'Site inspection visits on Saturday.']);
        StaffReport::create(['staff_id' => $staff['site_supervisor']->id, 'week_start' => $lastWeek, 'accomplishments' => 'Block 1 and 2 foundations completed.']);

        StaffQuery::create(['staff_id' => $staff['staff']->id, 'issued_by' => $staff['hr']->id, 'subject' => 'Late resumption on three days', 'body' => 'You resumed after 9:00am on three days last week. Explain in writing.', 'respond_by' => now()->addDays(2)]);
    }
}
