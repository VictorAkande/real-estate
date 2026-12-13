<?php

namespace Tests\Feature;

use App\Models\Erp\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeployHookTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/_deploy/post-deploy';

    public function test_hook_is_hidden_without_a_configured_token(): void
    {
        config(['app.deploy_token' => null]);

        $this->postJson(self::URL, [], ['X-Deploy-Token' => ''])->assertNotFound();
    }

    public function test_wrong_token_is_rejected(): void
    {
        config(['app.deploy_token' => 'right-token']);

        $this->postJson(self::URL, [], ['X-Deploy-Token' => 'wrong-token'])->assertNotFound();
        $this->postJson(self::URL)->assertNotFound();
    }

    public function test_migrates_without_testers_when_no_tester_password(): void
    {
        config(['app.deploy_token' => 'right-token', 'erp.tester_password' => null]);

        $this->postJson(self::URL, [], ['X-Deploy-Token' => 'right-token'])
            ->assertOk()
            ->assertJson(['migrate' => 'ok']);

        $this->assertSame(0, Staff::where('email', 'like', 'tester.%')->count());
    }

    public function test_creates_testers_for_every_role_and_never_returns_the_password(): void
    {
        config(['app.deploy_token' => 'right-token', 'erp.tester_password' => '12345678']);

        $response = $this->postJson(self::URL, [], ['X-Deploy-Token' => 'right-token'])->assertOk();

        $this->assertStringNotContainsString('12345678', $response->getContent());
        $this->assertSame(count(config('erp.roles')), Staff::count());
        $this->assertSame(count(config('erp.roles')) - count(config('erp.role_emails')), Staff::where('email', 'like', 'tester.%@worlden.test')->count());

        // A second deploy resets rather than duplicates.
        $this->postJson(self::URL, [], ['X-Deploy-Token' => 'right-token'])->assertOk();
        $this->assertSame(count(config('erp.roles')), Staff::count());

        $this->post('/erp/login', ['email' => 'worldensettlerproperties@gmail.com', 'password' => '12345678'])
            ->assertRedirect('/erp');
    }

    public function test_short_tester_password_fails_the_deploy_step(): void
    {
        config(['app.deploy_token' => 'right-token', 'erp.tester_password' => 'short']);

        $this->postJson(self::URL, [], ['X-Deploy-Token' => 'right-token'])->assertStatus(500);
        $this->assertSame(0, Staff::count());
    }
}
