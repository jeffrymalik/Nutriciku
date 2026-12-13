<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\TermsVersion;
use App\Models\User;
use App\Notifications\VerifyEmailLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $form = [
        'name' => 'Sari', 'email' => 'sari@example.com', 'phone' => '081234567890',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'accept_terms' => true,
    ];

    public function test_register_records_terms_and_never_grants_a_role(): void
    {
        Notification::fake();
        $terms = TermsVersion::create(['version' => '1', 'terms_body' => 'a', 'privacy_body' => 'b', 'published_at' => now()]);

        $this->postJson('/api/v1/register', [...$this->form, 'role' => 'admin'])->assertCreated()->assertJsonStructure(['token']);

        $user = User::firstWhere('email', 'sari@example.com');
        $this->assertSame(Role::Customer, $user->role);
        $this->assertDatabaseHas('terms_acceptances', ['user_id' => $user->id, 'terms_version_id' => $terms->id]);
        Notification::assertSentTo($user, VerifyEmailLink::class);
    }

    public function test_register_requires_terms(): void
    {
        $this->postJson('/api/v1/register', [...$this->form, 'accept_terms' => false])->assertJsonValidationErrors('accept_terms');
    }

    public function test_verification_link_must_be_signed(): void
    {
        $user = User::factory()->unverified()->create();
        $params = ['id' => $user->id, 'hash' => sha1($user->email)];

        $this->get(route('verification.verify', $params))->assertForbidden();
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), $params))->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_login_is_rate_limited_per_email(): void
    {
        $user = $this->user();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'salah'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
        $this->postJson('/api/v1/login', ['email' => $this->user()->email, 'password' => 'password'])->assertOk();
    }

    public function test_password_reset_revokes_old_tokens(): void
    {
        $user = $this->user();
        $user->createToken('lama');

        $this->postJson('/api/v1/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'baru12345'])->assertOk();
    }

    public function test_roles_are_kept_apart(): void
    {
        $this->actingAs($this->user(Role::Courier))->getJson('/api/v1/orders')->assertForbidden();
        $this->actingAs($this->user())->getJson('/api/v1/courier/deliveries')->assertForbidden();
        $this->actingAs($this->user())->get('/admin')->assertForbidden();
        $this->actingAs($this->user(Role::Courier))->get('/admin')->assertForbidden();
        $this->actingAs($this->user(Role::Admin))->get('/admin')->assertOk();
    }

    public function test_deactivated_account_loses_access(): void
    {
        $user = $this->user();
        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->getJson('/api/v1/me')->assertForbidden();
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
    }
}
