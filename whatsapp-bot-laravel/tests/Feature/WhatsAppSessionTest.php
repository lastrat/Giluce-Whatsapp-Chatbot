<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsAppSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppSessionTest extends TestCase
{
    use RefreshDatabase;

    private function user(int $max = 1): User
    {
        return User::factory()->create(['is_active' => true, 'max_sessions' => $max, 'plan_type' => 'free']);
    }

    public function test_dashboard_and_sessions_work_when_bot_is_offline(): void
    {
        // Real "connection refused": nothing listens on port 1
        config(['services.node_api_url' => 'http://127.0.0.1:1/api']);
        $user = $this->user();
        WhatsAppSession::create(['user_id' => $user->id, 'session_id' => 'abc', 'device_name' => 'Boutique', 'state' => 'authenticated']);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Hors ligne');
        $this->get('/sessions')->assertOk()->assertSee('Boutique')->assertSee('Bot hors ligne');
        // The session must NOT be deleted because the bot is down
        $this->assertDatabaseHas('whatsapp_sessions', ['session_id' => 'abc']);
    }

    public function test_create_session_sends_api_key_and_respects_plan_limit(): void
    {
        config(['services.node_api_key' => 'k3y', 'services.node_api_url' => 'http://bot.test/api']);
        Http::fake([
            'bot.test/api/sessions' => Http::response(['ok' => true, 'sessionId' => 'sess-1'], 201),
            'bot.test/api/sessions/*' => Http::response(['id' => 'sess-1', 'state' => 'waiting_qr', 'qr' => 'data:image/png;base64,xx']),
        ]);
        $user = $this->user(1);

        $this->actingAs($user)->post('/sessions', ['device_name' => 'Mon téléphone'])
            ->assertRedirect('/sessions/sess-1');
        Http::assertSent(fn (Request $r) => $r->hasHeader('X-Api-Key', 'k3y') && $r['device_name'] === 'Mon téléphone');
        $this->assertDatabaseHas('whatsapp_sessions', ['session_id' => 'sess-1', 'user_id' => $user->id]);

        $this->get('/sessions/sess-1')->assertOk()->assertSee('Mon téléphone');

        // Limit reached
        $this->post('/sessions', ['device_name' => 'Deuxième'])->assertSessionHas('error');
        $this->assertSame(1, WhatsAppSession::count());
    }

    public function test_users_cannot_touch_someone_elses_session(): void
    {
        Http::fake();
        $owner = $this->user();
        $intruder = $this->user();
        WhatsAppSession::create(['user_id' => $owner->id, 'session_id' => 'owned', 'device_name' => 'A', 'state' => 'authenticated']);

        $this->actingAs($intruder);
        $this->get('/sessions/owned')->assertForbidden();
        $this->get('/sessions/owned/qr')->assertForbidden();
        $this->post('/sessions/owned/reconnect')->assertForbidden();
        $this->post('/sessions/owned/pairing-code', ['phone' => '237690000000'])->assertForbidden();
        $this->delete('/sessions/owned')->assertForbidden();

        Http::assertNothingSent();
        $this->assertDatabaseHas('whatsapp_sessions', ['session_id' => 'owned']);
    }

    public function test_qr_polling_and_pairing_code(): void
    {
        Http::fake([
            '*/sessions/s1/pairing-code' => Http::response(['ok' => true, 'pairingCode' => 'ABCD1234']),
            '*/sessions/s1' => Http::response(['id' => 's1', 'state' => 'authenticated', 'phoneNumber' => '237690000000']),
        ]);
        $user = $this->user();
        WhatsAppSession::create(['user_id' => $user->id, 'session_id' => 's1', 'device_name' => 'A', 'state' => 'waiting_qr']);

        $this->actingAs($user)->getJson('/sessions/s1/qr')
            ->assertOk()->assertJson(['state' => 'authenticated', 'phoneNumber' => '237690000000']);
        $this->assertDatabaseHas('whatsapp_sessions', ['session_id' => 's1', 'state' => 'authenticated', 'phone_number' => '237690000000']);

        $this->postJson('/sessions/s1/pairing-code', ['phone' => '+237 690 000 000'])
            ->assertOk()->assertJson(['success' => true, 'code' => 'ABCD1234']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/pairing-code') && $r['phone'] === '237690000000');

        $this->postJson('/sessions/s1/pairing-code', ['phone' => 'abc'])->assertStatus(422);
    }

    public function test_delete_session(): void
    {
        Http::fake(['*' => Http::response(['ok' => true])]);
        $user = $this->user();
        WhatsAppSession::create(['user_id' => $user->id, 'session_id' => 'gone', 'device_name' => 'A', 'state' => 'authenticated']);

        $this->actingAs($user)->delete('/sessions/gone')->assertRedirect('/sessions');
        $this->assertDatabaseMissing('whatsapp_sessions', ['session_id' => 'gone']);
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/sessions/gone'));
    }
}
