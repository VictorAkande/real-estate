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
}
