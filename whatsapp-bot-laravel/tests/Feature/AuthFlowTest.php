<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Bot API: no session yet
        Http::fake(['*/sessions' => Http::response([], 200)]);
    }

    private function makeUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'jean@example.com',
            'password' => Hash::make('secret123'),
            'is_active' => true,
            'max_sessions' => 1,
            'plan_type' => 'free',
        ], $attrs));
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/features', '/how-it-works', '/pricing', '/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/sessions')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_user_can_register_and_lands_on_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Marie Ngo',
            'email' => '  Marie@Example.com ',
            'phone' => '+237 690 000 000',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'terms' => '1',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $user = User::first();
        $this->assertSame('marie@example.com', $user->email);
        $this->assertSame('free', $user->plan_type);
        $this->assertSame(1, $user->max_sessions);
        $this->assertTrue(Hash::check('motdepasse1', $user->password));

        $this->get('/dashboard')->assertOk()->assertSee('Bonjour Marie');
    }

    public function test_registration_validation_in_french(): void
    {
        $this->makeUser();

        $this->from('/register')->post('/register', [
            'name' => 'X',
            'email' => 'jean@example.com',
            'password' => 'short',
            'password_confirmation' => 'other',
        ])->assertRedirect('/register')
          ->assertSessionHasErrors(['name', 'email', 'password', 'terms']);

        $errors = session('errors')->getBag('default');
        $this->assertStringContainsString('existe déjà', $errors->first('email'));
        $this->assertStringContainsString('conditions', $errors->first('terms'));
        $this->assertGuest();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => 'JEAN@example.com', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        // Logout now redirects (it used to return raw JSON)
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_redirects_to_intended_page(): void
    {
        $this->makeUser();
        $this->get('/profile')->assertRedirect('/login');
        $this->post('/login', ['email' => 'jean@example.com', 'password' => 'secret123'])
            ->assertRedirect('/profile');
    }

    public function test_wrong_password_and_unknown_email_give_the_same_error(): void
    {
        $this->makeUser();

        $this->from('/login')->post('/login', ['email' => 'jean@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Email ou mot de passe incorrect.']);
        $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Email ou mot de passe incorrect.']);
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_5_failures(): void
    {
        $this->makeUser();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'jean@example.com', 'password' => 'wrong']);
        }
        // Even the right password is refused while locked
        $this->from('/login')->post('/login', ['email' => 'jean@example.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_and_is_kicked_out(): void
    {
        $user = $this->makeUser(['is_active' => false]);

        $this->from('/login')->post('/login', ['email' => 'jean@example.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Deactivated while logged in
        $user->update(['is_active' => true]);
        $this->actingAs($user);
        $user->update(['is_active' => false]);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logged_in_user_is_redirected_away_from_login(): void
    {
        $this->actingAs($this->makeUser());
        $this->get('/login')->assertRedirect('/dashboard');
        $this->get('/register')->assertRedirect('/dashboard');
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->post('/forgot-password', ['email' => 'jean@example.com'])->assertSessionHas('success');
        // Unknown email: same answer, no enumeration
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;
            return true;
        });

        $this->get('/reset-password/' . $token . '?email=jean@example.com')->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'jean@example.com',
            'password' => 'nouveau123',
            'password_confirmation' => 'nouveau123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('nouveau123', $user->fresh()->password));
    }

    public function test_profile_update_and_password_change(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->get('/profile')->assertOk();

        $this->put('/profile', ['name' => 'Jean Paul', 'email' => 'jp@example.com', 'phone' => '+237690000000'])
            ->assertSessionHas('success');
        $this->assertSame('jp@example.com', $user->fresh()->email);

        $this->from('/profile')->put('/profile/password', [
            'current_password' => 'wrong',
            'password' => 'nouveau123',
            'password_confirmation' => 'nouveau123',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->put('/profile/password', [
            'current_password' => 'secret123',
            'password' => 'nouveau123',
            'password_confirmation' => 'nouveau123',
        ])->assertSessionHas('success');
        $this->assertTrue(Hash::check('nouveau123', $user->fresh()->password));
    }

    public function test_account_deletion_requires_password(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->from('/profile')->delete('/profile', ['delete_password' => 'wrong'])
            ->assertSessionHasErrorsIn('deletion', 'delete_password');
        $this->assertNotNull($user->fresh());

        $this->delete('/profile', ['delete_password' => 'secret123'])->assertRedirect('/');
        $this->assertNull($user->fresh());
        $this->assertGuest();
    }
}
