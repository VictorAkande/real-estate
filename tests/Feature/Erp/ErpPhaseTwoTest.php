<?php

namespace Tests\Feature\Erp;

use App\Models\Erp\Attendance;
use App\Models\Erp\Material;
use App\Models\Erp\Site;
use App\Models\Erp\Staff;
use App\Models\Erp\StaffQuery;
use App\Models\Erp\StaffReport;
use App\Models\Erp\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ErpPhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    // ---- Attendance -----------------------------------------------------

    public function test_staff_sign_in_and_out_once_a_day_from_their_dashboard(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:30', 'Africa/Lagos')->utc());
        $staff = Staff::factory()->role('secretary')->create();

        $this->actingAs($staff, 'erp')->get('/erp')->assertSee('Sign in for today');

        $this->post('/erp/attendance/clock')->assertSessionHas('status', fn ($s) => str_contains($s, 'signed in at 8:30am'));
        $this->travel(8)->hours();
        $this->post('/erp/attendance/clock')->assertSessionHas('status', fn ($s) => str_contains($s, 'signed out at 4:30pm') && str_contains($s, '8'));
        $this->post('/erp/attendance/clock')->assertSessionHas('status', fn ($s) => str_contains($s, 'already signed in and out'));

        $row = Attendance::sole();
        $this->assertSame('2026-12-01', $row->date->toDateString());
        $this->assertEquals(8.0, $row->hoursWorked());
        $this->assertFalse($row->isLate());
    }

    public function test_attendance_dates_use_lagos_time_and_mark_lateness(): void
    {
        // 23:30 UTC on 30 Nov is 00:30 on 1 Dec in Lagos.
        $this->travelTo(Carbon::parse('2026-11-30 23:30', 'UTC'));
        $this->assertSame('2026-12-01', Attendance::today());

        $this->travelTo(Carbon::parse('2026-12-01 09:20', 'Africa/Lagos')->utc());
        [$row] = Attendance::toggle(Staff::factory()->create(), 'self');
        $this->assertTrue($row->isLate());
    }

    public function test_md_and_kiosk_accounts_do_not_clock_in(): void
    {
        $this->actingAs(Staff::factory()->role('md')->create(), 'erp')->post('/erp/attendance/clock')->assertForbidden();
        $this->actingAs(Staff::factory()->role('attendance')->create(), 'erp')->post('/erp/attendance/clock')->assertForbidden();
    }

    public function test_kiosk_signs_staff_in_and_out_with_their_own_password(): void
    {
        $kiosk = Staff::factory()->role('attendance')->create();
        $driver = Staff::factory()->role('driver')->create(['email' => 'driver@example.com']);

        $this->actingAs($kiosk, 'erp')->get('/erp')->assertRedirect('/erp/attendance/kiosk');
        $this->get('/erp/attendance/kiosk')->assertOk()->assertSee('Sign in or sign out');

        $this->post('/erp/attendance/kiosk', ['email' => 'driver@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertSame(0, Attendance::count());

        $this->post('/erp/attendance/kiosk', ['email' => 'driver@example.com', 'password' => 'password'])->assertSessionHas('status');
        $row = Attendance::sole();
        $this->assertSame($driver->id, $row->staff_id);
        $this->assertSame('kiosk', $row->clock_in_via);

        // The kiosk stays signed in as the kiosk, not as the driver.
        $this->assertAuthenticatedAs($kiosk, 'erp');

        $this->post('/erp/attendance/kiosk', ['email' => 'driver@example.com', 'password' => 'password']);
        $this->assertNotNull($row->fresh()->clock_out_at);

        // Other roles can't use the kiosk.
        $this->actingAs($driver, 'erp')->get('/erp/attendance/kiosk')->assertForbidden();
    }

    public function test_md_dashboard_and_attendance_page_show_who_is_in(): void
    {
        $md = Staff::factory()->role('md')->create();
        $in = Staff::factory()->role('accountant')->create(['name' => 'Bola Accountant']);
        Staff::factory()->role('secretary')->create(['name' => 'Kemi Secretary']);
        Attendance::toggle($in, 'self');

        $this->actingAs($md, 'erp')->get('/erp')->assertSee('1 of 2 signed in')->assertSee('Bola Accountant');
        $this->get('/erp/attendance')->assertOk()->assertSee('Kemi Secretary')->assertSee('Not signed in');
    }

    // ---- HR -------------------------------------------------------------

    public function test_hr_records_managers_and_drivers(): void
    {
        $hr = Staff::factory()->role('hr')->create();
        $driver = Staff::factory()->role('driver')->create(['name' => 'Musa Driver', 'license_number' => 'LIC-1', 'license_expiry' => now()->addDays(10), 'vehicle' => 'Hilux']);
        $manager = Staff::factory()->role('manager')->create(['name' => 'Ada Manager']);

        $this->assertStringStartsWith('WSP-ST-', $driver->fresh()->staff_no);

        $this->actingAs($hr, 'erp');
        $this->get('/erp/hr/staff')->assertOk()->assertSee('Musa Driver')->assertSee('Ada Manager');
        $this->get('/erp/hr/managers')->assertOk()->assertSee('Ada Manager')->assertDontSee('Musa Driver');
        $this->get('/erp/hr/drivers')->assertOk()->assertSee('Musa Driver')->assertSee('LIC-1')->assertSee('Expires soon')->assertDontSee('Ada Manager');
        $this->get("/erp/hr/staff/{$manager->id}")->assertOk()->assertSee('Attendance');

        $this->put("/erp/staff/{$driver->id}", [
            'name' => 'Musa Driver', 'email' => $driver->email, 'role' => 'driver', 'is_active' => 1,
            'job_title' => 'Senior Driver', 'department' => 'Logistics', 'vehicle' => 'Hiace, KSH-1',
        ])->assertRedirect();
        $this->assertSame('Logistics', $driver->fresh()->department);

        $this->actingAs(Staff::factory()->role('secretary')->create(), 'erp')->get('/erp/hr/staff')->assertForbidden();
    }

    // ---- Site stock -----------------------------------------------------

    private function site(?Staff $supervisor = null): Site
    {
        return Site::create(['name' => 'Phase 1', 'supervisor_id' => $supervisor?->id, 'status' => 'active']);
    }

    public function test_supervisor_records_stock_at_their_site_and_cannot_over_issue(): void
    {
        $sup = Staff::factory()->role('site_supervisor')->create();
        $site = $this->site($sup);
        $other = $this->site();
        $cement = Material::create(['name' => 'Cement', 'unit' => 'bags', 'reorder_level' => 20]);

        $this->actingAs($sup, 'erp');
        $this->get('/erp/sites')->assertOk()->assertSee('Phase 1');
        $this->get("/erp/sites/{$other->id}")->assertForbidden();
        $this->post("/erp/sites/{$other->id}/movements", ['type' => 'received', 'material_id' => $cement->id, 'quantity' => 5, 'movement_date' => now()->toDateString()])->assertForbidden();

        $this->post("/erp/sites/{$site->id}/movements", ['type' => 'received', 'material_id' => $cement->id, 'quantity' => 100, 'movement_date' => now()->toDateString(), 'party' => 'Dangote'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'On hand now: 100 bags'));

        $this->post("/erp/sites/{$site->id}/movements", ['type' => 'issued', 'material_id' => $cement->id, 'quantity' => 30, 'movement_date' => now()->toDateString()])
            ->assertSessionHasErrors('purpose');

        $this->post("/erp/sites/{$site->id}/movements", ['type' => 'issued', 'material_id' => $cement->id, 'quantity' => 150, 'movement_date' => now()->toDateString(), 'purpose' => 'Foundation'])
            ->assertSessionHasErrors('quantity');

        $this->post("/erp/sites/{$site->id}/movements", ['type' => 'issued', 'material_id' => $cement->id, 'quantity' => 85, 'movement_date' => now()->toDateString(), 'purpose' => 'Foundation'])
            ->assertSessionHas('status');

        $this->assertEquals(15, $site->onHand($cement->id));
        $level = $site->stockLevels()->first();
        $this->assertEquals(100, $level->received);
        $this->assertEquals(85, $level->issued);
        $this->assertTrue($level->low);

        $this->get("/erp/sites/{$site->id}")->assertOk()->assertSee('Low')->assertSee('Foundation');
        $this->get('/erp')->assertSee('1 low on stock');

        // Supervisors can add materials but not create sites.
        $this->post('/erp/materials', ['name' => 'Sharp sand', 'unit' => 'tonnes'])->assertSessionHas('status');
        $this->get('/erp/sites/create')->assertForbidden();
    }

    public function test_head_admin_manages_all_sites(): void
    {
        $admin = Staff::factory()->role('head_admin')->create();
        $sup = Staff::factory()->role('site_supervisor')->create();

        $this->actingAs($admin, 'erp')->post('/erp/sites', ['name' => 'Gardens block A', 'supervisor_id' => $sup->id, 'status' => 'active'])->assertRedirect();
        $site = Site::sole();
        $cement = Material::create(['name' => 'Cement', 'unit' => 'bags']);

        $this->post("/erp/sites/{$site->id}/movements", ['type' => 'received', 'material_id' => $cement->id, 'quantity' => 10, 'movement_date' => now()->toDateString()])->assertSessionHas('status');
        $this->get('/erp/materials')->assertOk()->assertSee('Cement');
        $this->put("/erp/materials/{$cement->id}", ['name' => 'Cement 50kg', 'unit' => 'bags', 'reorder_level' => 5])->assertSessionHas('status');

        $this->assertSame(1, StockMovement::count());
        $this->actingAs(Staff::factory()->role('accountant')->create(), 'erp')->get('/erp/sites')->assertForbidden();
    }

    // ---- Weekly reports -------------------------------------------------

    public function test_weekly_report_submit_edit_review_cycle(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 10:00', 'Africa/Lagos')->utc()); // a Thursday
        $staff = Staff::factory()->role('staff')->create(['name' => 'Tunde Staff']);
        $manager = Staff::factory()->role('manager')->create();

        $this->actingAs($staff, 'erp')->get('/erp')->assertSee("This week's report isn't submitted yet.", false);
        $this->post('/erp/my-reports', ['accomplishments' => 'Visited 5 prospects'])->assertSessionHas('status', 'Weekly report submitted.');
        $this->post('/erp/my-reports', ['accomplishments' => 'Visited 6 prospects'])->assertSessionHas('status', 'Weekly report updated.');

        $report = StaffReport::sole();
        $this->assertSame('2026-11-30', $report->week_start->toDateString());
        $this->assertSame('Visited 6 prospects', $report->accomplishments);

        $this->actingAs($manager, 'erp')->get('/erp/staff-reports')->assertOk()->assertSee('Tunde Staff')->assertSee('Awaiting review');
        $this->get("/erp/staff-reports/{$report->id}")->assertOk()->assertSee('Visited 6 prospects');
        $this->post("/erp/staff-reports/{$report->id}/review", ['review_comment' => 'Good week'])->assertRedirect();

        $this->actingAs($staff, 'erp')->post('/erp/my-reports', ['accomplishments' => 'Changed after review'])->assertSessionHasErrors('accomplishments');
        $this->assertSame('Visited 6 prospects', $report->fresh()->accomplishments);

        // Staff can't read other people's reports.
        $other = Staff::factory()->role('staff')->create();
        $this->actingAs($other, 'erp')->get("/erp/staff-reports/{$report->id}")->assertForbidden();
        $this->get('/erp/staff-reports')->assertForbidden();
    }

    // ---- Queries --------------------------------------------------------

    public function test_query_issue_respond_close_cycle(): void
    {
        $hr = Staff::factory()->role('hr')->create();
        $staff = Staff::factory()->role('staff')->create();
        $bystander = Staff::factory()->role('staff')->create();

        $this->actingAs($staff, 'erp')->post('/erp/queries', ['staff_id' => $bystander->id, 'subject' => 'x', 'body' => 'y'])->assertForbidden();

        $this->actingAs($hr, 'erp')->post('/erp/queries', [
            'staff_id' => $staff->id, 'subject' => 'Late resumption', 'body' => 'Explain why you resumed late.', 'respond_by' => now()->addDays(2)->toDateString(),
        ])->assertRedirect();
        $query = StaffQuery::sole();

        $this->actingAs($staff, 'erp')->get('/erp')->assertSee('You have a query: Late resumption');
        $this->get('/erp/queries')->assertOk()->assertSee('Late resumption');
        $this->post("/erp/queries/{$query->id}/respond", ['response' => 'Traffic on Oyo road.'])->assertSessionHas('status');
        $this->post("/erp/queries/{$query->id}/respond", ['response' => 'Second answer'])->assertSessionHasErrors('response');
        $this->assertSame('responded', $query->fresh()->status);

        $this->actingAs($bystander, 'erp')->get("/erp/queries/{$query->id}")->assertForbidden();
        $this->get('/erp/queries')->assertDontSee('Late resumption');

        $this->actingAs($hr, 'erp')->get('/erp')->assertSee('awaiting your decision');
        $this->post("/erp/queries/{$query->id}/close", ['outcome' => 'Explanation accepted.'])->assertSessionHas('status');
        $this->assertSame('closed', $query->fresh()->status);
        $this->get("/erp/queries/{$query->id}")->assertSee('Explanation accepted.');
    }

    public function test_hr_cannot_query_themselves(): void
    {
        $hr = Staff::factory()->role('hr')->create();

        $this->actingAs($hr, 'erp')->post('/erp/queries', ['staff_id' => $hr->id, 'subject' => 'x', 'body' => 'y'])->assertSessionHasErrors('staff_id');
    }

    // ---- Every page renders for every role it is meant for ---------------

    public function test_demo_data_pages_render_for_each_role(): void
    {
        $this->seed(\Database\Seeders\ErpDemoSeeder::class);

        $site = Site::first();
        $report = StaffReport::first();
        $query = StaffQuery::first();

        foreach (array_keys(config('erp.roles')) as $role) {
            $me = Staff::where('email', "{$role}@demo.test")->first();
            $this->actingAs($me, 'erp');

            $this->get('/erp')->assertStatus($role === 'attendance' ? 302 : 200);

            $pages = [
                '/erp/hr/staff' => $me->allows('hr.view'),
                '/erp/hr/drivers' => $me->allows('hr.view'),
                "/erp/hr/staff/{$me->id}" => $me->allows('hr.view'),
                '/erp/attendance' => $me->allows('attendance.view'),
                '/erp/attendance/kiosk' => $me->allows('attendance.kiosk'),
                '/erp/sites' => $me->allows('stock.manage') || $me->allows('stock.record'),
                "/erp/sites/{$site->id}" => $me->allows('stock.manage') || $site->supervisor_id === $me->id,
                '/erp/materials' => $me->allows('stock.manage') || $me->allows('stock.record'),
                '/erp/staff-reports' => $me->allows('staff_reports.review'),
                "/erp/staff-reports/{$report->id}" => $me->allows('staff_reports.review') || $report->staff_id === $me->id,
                '/erp/my-reports' => $me->takesAttendance(),
                '/erp/queries' => true,
                "/erp/queries/{$query->id}" => $me->allows('queries.issue') || $query->staff_id === $me->id,
            ];

            foreach ($pages as $url => $allowed) {
                $this->get($url)->assertStatus($allowed ? 200 : 403);
            }
        }
    }
}
