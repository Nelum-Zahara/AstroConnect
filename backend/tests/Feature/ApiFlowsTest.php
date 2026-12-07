<?php

namespace Tests\Feature;

use App\Models\Astrologer;
use App\Models\Consultation;
use App\Models\Horoscope;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $overrides = []): User
    {
        $user = new User(array_merge([
            'name'           => 'Test User',
            'email'          => 'user' . uniqid() . '@example.com',
            'password'       => Hash::make('secret123'),
            'gender'         => 'male',
        ], $overrides));

        $user->role           = $overrides['role'] ?? 'user';
        $user->is_active      = $overrides['is_active'] ?? true;
        $user->wallet_balance = $overrides['wallet_balance'] ?? 0.00;
        $user->save();

        return $user;
    }

    private function createAstrologer(array $overrides = []): Astrologer
    {
        return Astrologer::create(array_merge([
            'name'                 => 'Acharya Test',
            'email'                => 'astro' . uniqid() . '@example.com',
            'gender'               => 'male',
            'specialties'          => ['Vedic Astrology'],
            'languages'            => ['English', 'Hindi'],
            'experience_years'     => 10,
            'per_minute_chat_rate' => 20.00,
            'per_minute_call_rate' => 30.00,
            'rating'               => 4.80,
            'is_verified'          => true,
            'status'               => 'online',
        ], $overrides));
    }

    public function test_public_endpoints_and_sqlite_astrologer_listing_work(): void
    {
        $this->createAstrologer(['name' => 'Online Astro', 'status' => 'online']);
        $this->createAstrologer(['name' => 'Offline Astro', 'status' => 'offline']);
        $this->createAstrologer(['name' => 'Unverified Astro', 'is_verified' => false]);

        $this->getJson('/api/health')->assertOk()->assertJsonPath('status', 'ok');
        $this->getJson('/api/v1/banners')->assertOk()->assertJsonPath('status', 'success');

        Horoscope::create([
            'sign'         => 'aries',
            'date'         => now()->toDateString(),
            'date_range'   => 'Mar 21 - Apr 19',
            'element'      => 'Fire',
            'lucky_color'  => 'Gold',
            'lucky_number' => 7,
            'mood'         => 'Inspired',
            'prediction'   => 'Custom DB prediction for today.',
        ]);

        $this->getJson('/api/v1/horoscopes/aries')
            ->assertOk()
            ->assertJsonPath('data.prediction', 'Custom DB prediction for today.');

        $res = $this->getJson('/api/v1/astrologers');
        $res->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Online Astro');
    }

    public function test_wallet_recharge_returns_fresh_balance_and_honors_idempotency(): void
    {
        Setting::set('min_wallet_recharge', '50', 'consultation');
        $user  = $this->createUser(['wallet_balance' => 100.00]);
        $token = $user->createToken('test')->plainTextToken;

        $first = $this->withToken($token)->postJson('/api/v1/wallet/recharge', [
            'amount'          => 250,
            'payment_method'  => 'upi',
            'idempotency_key' => 'key-123',
        ]);

        $first->assertOk()->assertJsonPath('data.new_balance', 350);

        // Retrying with same idempotency_key must not double-credit
        $retry = $this->withToken($token)->postJson('/api/v1/wallet/recharge', [
            'amount'          => 250,
            'payment_method'  => 'upi',
            'idempotency_key' => 'key-123',
        ]);

        $retry->assertOk()->assertJsonPath('data.new_balance', 350);
        $this->assertEquals(350.00, (float) $user->fresh()->wallet_balance);
    }

    public function test_deactivated_user_is_blocked_and_token_revoked(): void
    {
        $user  = $this->createUser(['is_active' => false]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(403);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_consultation_lifecycle_prevents_offline_booking_double_end_and_negative_balance(): void
    {
        Setting::set('free_first_consultation', '0', 'consultation');
        Setting::set('platform_commission', '20', 'consultation');

        $customer       = $this->createUser(['wallet_balance' => 120.00]);
        $astroUser      = $this->createUser(['role' => 'astrologer']);
        $offlineAstro   = $this->createAstrologer(['status' => 'offline']);
        $onlineAstro    = $this->createAstrologer([
            'user_id'              => $astroUser->id,
            'status'               => 'online',
            'per_minute_chat_rate' => 20.00,
        ]);

        $customerToken = $customer->createToken('cust')->plainTextToken;
        $astroToken    = $astroUser->createToken('astro')->plainTextToken;

        // Offline astrologer cannot be booked
        $this->withToken($customerToken)->postJson('/api/v1/consultations/initiate', [
            'astrologer_id' => $offlineAstro->id,
            'type'          => 'chat',
        ])->assertStatus(409);

        // Initiate with online astrologer (requires 5 * 20 = 100)
        $init = $this->withToken($customerToken)->postJson('/api/v1/consultations/initiate', [
            'astrologer_id' => $onlineAstro->id,
            'type'          => 'chat',
        ]);
        $init->assertStatus(201);
        $consultationId = $init->json('data.consultation.id');

        // Cannot start a second concurrent session
        $this->withToken($customerToken)->postJson('/api/v1/consultations/initiate', [
            'astrologer_id' => $onlineAstro->id,
            'type'          => 'chat',
        ])->assertStatus(409);

        // Two-way chat messaging
        $this->withToken($customerToken)
            ->postJson("/api/v1/consultations/{$consultationId}/messages", ['message' => 'Hello Acharya'])
            ->assertStatus(201)
            ->assertJsonPath('data.sender_type', 'user');

        $this->app['auth']->forgetGuards();

        $this->withToken($astroToken)
            ->postJson("/api/v1/consultations/{$consultationId}/messages", ['message' => 'Namaste!'])
            ->assertStatus(201)
            ->assertJsonPath('data.sender_type', 'astrologer');

        $this->app['auth']->forgetGuards();

        // Simulate 10 minutes elapsed (10 * 20 = 200 > wallet 120; must cap at 120 so balance >= 0)
        Consultation::whereKey($consultationId)->update(['started_at' => now()->subMinutes(10)]);

        $end = $this->withToken($customerToken)->postJson("/api/v1/consultations/{$consultationId}/end");
        $end->assertOk()
            ->assertJsonPath('data.duration_minutes', 10)
            ->assertJsonPath('data.total_billed', 120)
            ->assertJsonPath('data.wallet_balance', 0);

        $consultation = Consultation::find($consultationId);
        $this->assertEquals(24.00, (float) $consultation->platform_commission);
        $this->assertEquals(96.00, (float) $consultation->astrologer_earning);
        $this->assertEquals('online', $onlineAstro->fresh()->status);

        // Duplicate end is rejected
        $this->withToken($customerToken)
            ->postJson("/api/v1/consultations/{$consultationId}/end")
            ->assertStatus(400);

        // Rating works once and rejects duplicate rating
        $this->withToken($customerToken)
            ->postJson("/api/v1/consultations/{$consultationId}/rate", ['rating' => 5, 'review' => 'Great!'])
            ->assertOk();

        $this->withToken($customerToken)
            ->postJson("/api/v1/consultations/{$consultationId}/rate", ['rating' => 4])
            ->assertStatus(409);

        // Astrologer panel API shows earnings
        $this->app['auth']->forgetGuards();
        $this->withToken($astroToken)
            ->getJson('/api/v1/astrologer/profile')
            ->assertOk()
            ->assertJsonPath('data.total_earnings', 96);
    }

    public function test_free_first_consultation_applies_configured_free_minutes(): void
    {
        Setting::set('free_first_consultation', '1', 'consultation');
        Setting::set('free_consultation_minutes', '5', 'consultation');

        $customer   = $this->createUser(['wallet_balance' => 0.00]);
        $astrologer = $this->createAstrologer(['per_minute_chat_rate' => 25.00]);
        $token      = $customer->createToken('cust')->plainTextToken;

        $init = $this->withToken($token)->postJson('/api/v1/consultations/initiate', [
            'astrologer_id' => $astrologer->id,
            'type'          => 'chat',
        ]);
        $init->assertStatus(201);
        $consultationId = $init->json('data.consultation.id');

        Consultation::whereKey($consultationId)->update(['started_at' => now()->subMinutes(4)]);

        $end = $this->withToken($token)->postJson("/api/v1/consultations/{$consultationId}/end");
        $end->assertOk()
            ->assertJsonPath('data.total_billed', 0)
            ->assertJsonPath('data.consultation.free_minutes_applied', 4);
    }

    public function test_maintenance_mode_blocks_api_except_health_and_banners(): void
    {
        Setting::set('system_status', 'maintenance', 'system');

        $this->getJson('/api/health')->assertOk();
        $this->getJson('/api/v1/banners')->assertOk()->assertJsonPath('data.system_status', 'maintenance');
        $this->getJson('/api/v1/astrologers')->assertStatus(503)->assertJsonPath('status', 'maintenance');
    }
}
