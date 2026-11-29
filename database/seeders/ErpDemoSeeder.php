<?php

namespace Database\Seeders;

use App\Models\Erp\Client;
use App\Models\Erp\Estate;
use App\Models\Erp\Plot;
use App\Models\Erp\Staff;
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
}
