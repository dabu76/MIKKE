<?php

namespace Tests\Feature\Admin;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminSessionTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN = '/api/v1/admin/login';

    private const ME = '/api/v1/admin/me';

    private function admin(array $attributes = [], bool $member = true): User
    {
        $user = User::factory()->create(['email' => 'admin@example.com', 'name' => 'Admin', ...$attributes]);

        if ($member) {
            $organization = Organization::create(['name' => 'テスト組織']);
            $user->organizations()->attach($organization->id, ['role' => Organization::ROLE_OWNER]);
        }

        return $user;
    }

    private function login(string $password = 'password', string $email = 'admin@example.com'): TestResponse
    {
        return $this->postJson(self::LOGIN, ['email' => $email, 'password' => $password]);
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $this->admin();

        $profile = ['data' => [
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'organization' => ['name' => 'テスト組織'],
            'role' => 'owner',
        ]];
        $this->login(email: ' Admin@Example.com ')->assertOk()->assertExactJson($profile);
        $this->getJson(self::ME)->assertOk()->assertExactJson($profile);

        $this->postJson('/api/v1/admin/logout')->assertNoContent();
        Auth::forgetGuards();
        $this->getJson(self::ME)->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_login_changes_the_session_id(): void
    {
        $this->admin();
        $this->getJson(self::ME);
        $before = session()->getId();

        $this->login()->assertOk();

        $this->assertNotSame($before, session()->getId());
    }

    public function test_failures_look_the_same(): void
    {
        $this->admin();
        $wrong = $this->login('wrong')->assertUnauthorized()->json();
        $unknown = $this->login(email: 'nobody@example.com')->assertUnauthorized()->json();

        $this->assertSame($wrong, $unknown);
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $this->admin(['is_active' => false]);
        $this->login()->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_user_without_organization_cannot_log_in(): void
    {
        $this->admin(member: false);
        $this->login()->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_access_stops_when_the_account_is_disabled_or_removed(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->getJson(self::ME)->assertOk();

        $user->update(['is_active' => false]);
        $this->getJson(self::ME)->assertUnauthorized();

        $user->update(['is_active' => true]);
        $user->organizations()->detach();
        $this->getJson(self::ME)->assertUnauthorized();
    }

    public function test_input_is_validated(): void
    {
        $this->postJson(self::LOGIN, ['email' => ['x']])->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_error')
            ->assertJsonStructure(['error' => ['details' => ['email', 'password']]]);
    }

    public function test_repeated_attempts_are_limited(): void
    {
        $this->admin();
        foreach (range(1, 5) as $ignored) {
            $this->login('wrong')->assertUnauthorized();
        }

        $this->login()->assertTooManyRequests()->assertJsonPath('error.code', 'too_many_requests');
    }

    public function test_command_creates_an_admin_who_can_log_in(): void
    {
        $this->artisan('mikke:create-admin')
            ->expectsQuestion('Email', 'New@Example.com')
            ->expectsQuestion('Password (at least 12 characters, not shown while typing)', 'correct horse battery')
            ->expectsQuestion('Password again', 'correct horse battery')
            ->assertSuccessful();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertNotSame('correct horse battery', $user->password_hash);
        $this->login('correct horse battery', 'new@example.com')->assertOk()->assertJsonPath('data.role', 'owner');
    }

    public function test_command_changes_the_password_of_an_existing_admin(): void
    {
        $user = $this->admin();
        $this->artisan('mikke:create-admin')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsConfirmation('This administrator already exists. Change the password?', 'yes')
            ->expectsQuestion('Password (at least 12 characters, not shown while typing)', 'another long password')
            ->expectsQuestion('Password again', 'another long password')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('another long password', $user->fresh()->password_hash));
        $this->assertSame(1, $user->organizations()->count());
    }

    public function test_command_rejects_short_or_mismatched_passwords(): void
    {
        $this->artisan('mikke:create-admin')
            ->expectsQuestion('Email', 'new@example.com')
            ->expectsQuestion('Password (at least 12 characters, not shown while typing)', 'short')
            ->assertFailed();
        $this->artisan('mikke:create-admin')
            ->expectsQuestion('Email', 'new@example.com')
            ->expectsQuestion('Password (at least 12 characters, not shown while typing)', 'correct horse battery')
            ->expectsQuestion('Password again', 'something different')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
