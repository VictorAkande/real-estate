<?php

namespace Tests\Feature\Erp;

use App\Models\Erp\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_shown_and_guests_are_sent_to_it(): void
    {
        $this->get('/erp/login')->assertOk()->assertSee('Staff sign in');
        $this->get('/erp')->assertRedirect('/erp/login');
        $this->get('/erp/clients')->assertRedirect('/erp/login');
    }

    public function test_staff_can_sign_in_and_out(): void
    {
        $md = Staff::factory()->role('md')->create(['email' => 'md@example.com']);

        $this->post('/erp/login', ['email' => 'md@example.com', 'password' => 'password'])
            ->assertRedirect('/erp');

        $this->assertAuthenticatedAs($md, 'erp');
        $this->assertGuest('web');
        $this->assertNotNull($md->fresh()->last_login_at);

        $this->get('/erp')->assertOk()->assertSee("Managing Director's Dashboard");

        $this->post('/erp/logout')->assertRedirect('/erp/login');
        $this->assertGuest('erp');
    }

    public function test_wrong_password_and_deactivated_accounts_are_refused(): void
    {
        Staff::factory()->create(['email' => 'a@example.com']);
        Staff::factory()->create(['email' => 'off@example.com', 'is_active' => false]);

        $this->post('/erp/login', ['email' => 'a@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->post('/erp/login', ['email' => 'off@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('erp');
    }

    public function test_staff_deactivated_mid_session_are_signed_out(): void
    {
        $staff = Staff::factory()->create();

        $this->actingAs($staff, 'erp')->get('/erp')->assertOk();

        $staff->update(['is_active' => false]);

        $this->get('/erp')->assertRedirect('/erp/login');
        $this->assertGuest('erp');
    }

    public function test_website_admin_accounts_cannot_use_the_erp(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'password' => 'password']);

        // A website session doesn't open the ERP...
        $this->actingAs($admin, 'web')->get('/erp')->assertRedirect('/erp/login');

        // ...and website credentials don't work on the ERP login.
        $this->post('/erp/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('erp');
    }

    public function test_erp_staff_cannot_open_the_website_admin(): void
    {
        Staff::factory()->role('md')->create(['email' => 'md@example.com']);

        $this->post('/erp/login', ['email' => 'md@example.com', 'password' => 'password'])->assertRedirect('/erp');

        $this->get('/admin')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest('web');
    }

    public function test_signing_out_of_the_erp_keeps_a_website_session(): void
    {
        $user = User::factory()->create();
        $md = Staff::factory()->role('md')->create();

        $this->actingAs($user, 'web')->actingAs($md, 'erp');

        $this->post('/erp/logout');

        $this->assertGuest('erp');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_signed_in_staff_visiting_login_go_to_dashboard(): void
    {
        $this->actingAs(Staff::factory()->create(), 'erp')->get('/erp/login')->assertRedirect('/erp');
    }

    public function test_staff_can_change_their_password(): void
    {
        $staff = Staff::factory()->create();

        $this->actingAs($staff, 'erp')->put('/erp/account/password', [
            'current_password' => 'wrong',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrors('current_password');

        $this->put('/erp/account/password', [
            'current_password' => 'password',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertRedirect('/erp');

        $this->assertTrue(password_verify('new-password-1', $staff->fresh()->password));
    }

    public function test_create_staff_command_makes_the_first_md(): void
    {
        $this->artisan('erp:create-staff')
            ->expectsQuestion('Full name', 'Victor Akande')
            ->expectsQuestion('Email', 'victor@example.com')
            ->expectsQuestion('Password (at least 8 characters)', 'secret-pass-1')
            ->assertSuccessful();

        $this->assertDatabaseHas('erp_staff', ['email' => 'victor@example.com', 'role' => 'md', 'is_active' => true]);
    }

    public function test_tester_accounts_are_created_for_every_role_and_can_be_removed(): void
    {
        $real = Staff::factory()->role('md')->create(['email' => 'victor@example.com']);

        $this->artisan('erp:testers')->assertSuccessful();

        $accounts = Staff::whereKeyNot($real->id)->get();
        $this->assertCount(count(config('erp.roles')), $accounts);
        $this->assertEqualsCanonicalizing(array_keys(config('erp.roles')), $accounts->pluck('role')->all());
        $this->assertTrue($accounts->every->is_active);
        $this->assertTrue($accounts->every->must_change_password);
        $this->assertSame('md', Staff::where('email', 'wsdirector01@gmail.com')->value('role'));
        $this->assertSame('head_admin', Staff::where('email', 'worldensettlerhq@gmail.com')->value('role'));
        $this->assertNotNull(Staff::where('email', 'tester.driver@worlden.test')->first());
        $this->assertNull(Staff::where('email', 'tester.md@worlden.test')->first());

        // Running again resets passwords instead of duplicating accounts.
        $before = Staff::where('email', 'tester.driver@worlden.test')->value('password');
        $this->artisan('erp:testers')->assertSuccessful();
        $this->assertSame(count(config('erp.roles')) + 1, Staff::count());
        $this->assertNotSame($before, Staff::where('email', 'tester.driver@worlden.test')->value('password'));

        $this->artisan('erp:testers --remove')
            ->expectsConfirmation('Delete 5 tester accounts ending in @worlden.test? Their attendance, reports and queries are deleted too.', 'yes')
            ->assertSuccessful();

        // Only the tester.* accounts go; the real role accounts stay.
        $this->assertSame(1 + count(config('erp.role_emails')), Staff::count());
        $this->assertTrue($real->fresh()->exists);
    }

    public function test_a_tester_can_sign_in_with_the_printed_password(): void
    {
        $this->artisan('erp:testers --domain=example.org')->assertSuccessful();

        $staff = Staff::where('email', 'tester.driver@example.org')->sole();
        $staff->update(['password' => 'known-pass-123']);

        $this->post('/erp/login', ['email' => 'tester.driver@example.org', 'password' => 'known-pass-123'])->assertRedirect('/erp');
        $this->assertAuthenticatedAs($staff, 'erp');
    }

    public function test_real_role_email_takes_over_the_old_tester_account(): void
    {
        $old = Staff::factory()->role('md')->create(['email' => 'tester.md@worlden.test', 'name' => 'Tester Managing Director']);

        $this->artisan('erp:testers --password=12345678')->assertSuccessful();

        $old->refresh();
        $this->assertSame('wsdirector01@gmail.com', $old->email);
        $this->assertSame('Managing Director', $old->name);
        $this->assertTrue($old->must_change_password);
        $this->assertSame(1, Staff::where('role', 'md')->count());
    }

    public function test_first_login_forces_a_password_change_before_anything_else(): void
    {
        $this->artisan('erp:testers --password=12345678')->assertSuccessful();

        $this->post('/erp/login', ['email' => 'wsdirector01@gmail.com', 'password' => '12345678'])->assertRedirect('/erp');

        $this->get('/erp')->assertRedirect('/erp/account/password');
        $this->get('/erp/clients')->assertRedirect('/erp/account/password');
        $this->get('/erp/account/password')->assertOk()->assertSee('choose your own password');

        // The new password must differ from the starting one.
        $this->put('/erp/account/password', [
            'current_password' => '12345678',
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ])->assertSessionHasErrors('password');

        $this->put('/erp/account/password', [
            'current_password' => '12345678',
            'password' => 'my-own-pass-1',
            'password_confirmation' => 'my-own-pass-1',
        ])->assertRedirect('/erp');

        $this->get('/erp')->assertOk();

        $md = Staff::where('email', 'wsdirector01@gmail.com')->sole();
        $this->assertFalse($md->must_change_password);

        // Later deploys leave a password the owner chose alone.
        $this->artisan('erp:testers --password=12345678')->assertSuccessful();
        $this->assertTrue(password_verify('my-own-pass-1', $md->fresh()->password));
        $this->assertFalse($md->fresh()->must_change_password);
    }

    public function test_signing_out_is_allowed_before_the_password_is_changed(): void
    {
        $staff = Staff::factory()->create(['must_change_password' => true]);

        $this->actingAs($staff, 'erp')->post('/erp/logout')->assertRedirect('/erp/login');
        $this->assertGuest('erp');
    }

    public function test_hr_set_passwords_must_be_changed_at_next_login(): void
    {
        $hr = Staff::factory()->role('hr')->create();
        $this->actingAs($hr, 'erp');

        $this->post('/erp/staff', [
            'name' => 'New Driver',
            'email' => 'newdriver@example.com',
            'role' => 'driver',
            'password' => 'given-pass-1',
            'is_active' => 1,
        ])->assertRedirect('/erp/staff');

        $this->assertTrue(Staff::where('email', 'newdriver@example.com')->sole()->must_change_password);
    }
}
