<?php

namespace Tests\Feature\Erp;

use App\Models\Erp\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_has_a_dashboard(): void
    {
        foreach (array_keys(config('erp.roles')) as $role) {
            $response = $this->actingAs(Staff::factory()->role($role)->create(), 'erp')->get('/erp');

            // The Attendance account is a front-desk kiosk and lands there instead.
            $role === 'attendance' ? $response->assertRedirect('/erp/attendance/kiosk') : $response->assertOk();
        }
    }

    public function test_pages_follow_the_role_permissions(): void
    {
        $pages = [
            '/erp/estates' => 'estates.view',
            '/erp/plots' => 'estates.view',
            '/erp/estates/create' => 'estates.manage',
            '/erp/clients' => 'clients.view',
            '/erp/clients/create' => 'clients.manage',
            '/erp/clients/import' => 'clients.manage',
            '/erp/payments' => 'payments.view',
            '/erp/documents' => 'documents.manage',
            '/erp/reports/defaulters' => 'reports.defaulters',
            '/erp/reports/sales' => 'reports.sales',
            '/erp/staff' => 'staff.manage',
            '/erp/staff/create' => 'staff.manage',
        ];

        foreach (array_keys(config('erp.roles')) as $role) {
            $staff = Staff::factory()->role($role)->create();

            foreach ($pages as $url => $ability) {
                $expected = $staff->allows($ability) ? 200 : 403;
                $this->actingAs($staff, 'erp')->get($url)->assertStatus($expected);
            }
        }
    }

    public function test_key_permissions_by_role(): void
    {
        $can = fn (string $role, string $ability) => Staff::factory()->role($role)->make()->allows($ability);

        $this->assertTrue($can('accountant', 'payments.record'));
        $this->assertFalse($can('secretary', 'payments.record'));
        $this->assertTrue($can('secretary', 'clients.manage'));
        $this->assertTrue($can('secretary', 'documents.manage'));
        $this->assertFalse($can('accountant', 'documents.manage'));
        $this->assertTrue($can('hr', 'staff.manage'));
        $this->assertFalse($can('manager', 'staff.manage'));
        $this->assertTrue($can('manager', 'reports.sales'));
        $this->assertTrue($can('head_admin', 'estates.manage'));
        $this->assertTrue($can('head_admin', 'broadcasts.send'));

        $this->assertTrue($can('attendance', 'attendance.kiosk'));
        $this->assertTrue($can('site_supervisor', 'stock.record'));
        $this->assertFalse($can('site_supervisor', 'stock.manage'));
        $this->assertTrue($can('hr', 'queries.issue'));
        $this->assertFalse($can('manager', 'queries.issue'));

        $only = ['attendance' => ['attendance.kiosk'], 'site_supervisor' => ['stock.record'], 'driver' => [], 'staff' => []];
        foreach ($only as $role => $allowed) {
            foreach (array_keys(config('erp.permissions')) as $ability) {
                $this->assertSame(in_array($ability, $allowed, true), $can($role, $ability), "{$role} / {$ability}");
            }
        }
    }

    public function test_md_can_do_everything(): void
    {
        $md = Staff::factory()->role('md')->create();

        foreach (array_keys(config('erp.permissions')) as $ability) {
            $this->assertTrue($md->allows($ability), $ability);
        }
    }

    public function test_hr_cannot_create_or_edit_md_accounts(): void
    {
        $hr = Staff::factory()->role('hr')->create();
        $md = Staff::factory()->role('md')->create();

        $this->actingAs($hr, 'erp')->post('/erp/staff', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'role' => 'md', 'password' => 'password123', 'is_active' => 1,
        ])->assertSessionHasErrors('role');

        $this->get("/erp/staff/{$md->id}/edit")->assertForbidden();

        $this->post('/erp/staff', [
            'name' => 'New Driver', 'email' => 'driver@example.com', 'role' => 'driver', 'password' => 'password123', 'is_active' => 1,
        ])->assertRedirect('/erp/staff');
        $this->assertDatabaseHas('erp_staff', ['email' => 'driver@example.com', 'role' => 'driver']);
    }

    public function test_staff_cannot_deactivate_themselves_or_change_their_own_role(): void
    {
        $md = Staff::factory()->role('md')->create();

        $this->actingAs($md, 'erp')->put("/erp/staff/{$md->id}", [
            'name' => $md->name, 'email' => $md->email, 'role' => 'driver', 'is_active' => 0,
        ])->assertRedirect('/erp/staff');

        $md->refresh();
        $this->assertSame('md', $md->role);
        $this->assertTrue($md->is_active);
    }

    public function test_broadcasts_reach_every_dashboard(): void
    {
        $md = Staff::factory()->role('md')->create();
        $driver = Staff::factory()->role('driver')->create();

        $this->actingAs($driver, 'erp')->post('/erp/broadcasts', ['title' => 'x', 'body' => 'y'])->assertForbidden();

        $this->actingAs($md, 'erp')->post('/erp/broadcasts', ['title' => 'Staff meeting', 'body' => 'Friday at 10am'])->assertRedirect();

        $this->actingAs($driver, 'erp')->get('/erp')->assertSee('Staff meeting')->assertSee('Friday at 10am');
    }
}
