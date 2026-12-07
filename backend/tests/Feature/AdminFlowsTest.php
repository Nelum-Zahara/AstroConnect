<?php

namespace Tests\Feature;

use App\Models\Astrologer;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = new User([
            'name'     => 'Admin',
            'email'    => 'admin' . uniqid() . '@astroconnect.com',
            'password' => Hash::make('admin1234'),
        ]);
        $admin->role      = 'admin';
        $admin->is_active = true;
        $admin->save();

        return $admin;
    }

    public function test_admin_cancelling_ongoing_consultation_releases_astrologer(): void
    {
        $admin = $this->createAdmin();

        $customer = new User([
            'name'     => 'Customer',
            'email'    => 'cust@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $customer->role      = 'user';
        $customer->is_active = true;
        $customer->save();

        $astrologer = Astrologer::create([
            'name'   => 'Busy Astro',
            'email'  => 'busy@astroconnect.com',
            'status' => 'busy',
        ]);

        $consultation = Consultation::create([
            'user_id'         => $customer->id,
            'astrologer_id'   => $astrologer->id,
            'type'            => 'chat',
            'status'          => 'ongoing',
            'per_minute_rate' => 20.00,
            'started_at'      => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.consultations.cancel', $consultation))
            ->assertRedirect();

        $this->assertEquals('cancelled', $consultation->fresh()->status);
        $this->assertEquals('online', $astrologer->fresh()->status);
    }

    public function test_admin_suspending_user_revokes_sanctum_tokens(): void
    {
        $admin = $this->createAdmin();

        $customer = new User([
            'name'     => 'Customer',
            'email'    => 'cust2@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $customer->role      = 'user';
        $customer->is_active = true;
        $customer->save();

        $customer->createToken('mobile');
        $this->assertCount(1, $customer->tokens);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $customer))
            ->assertRedirect();

        $this->assertFalse($customer->fresh()->is_active);
        $this->assertCount(0, $customer->fresh()->tokens);
    }

    public function test_admin_soft_delete_preserves_completed_consultations_and_blocks_ongoing(): void
    {
        $admin = $this->createAdmin();

        $customer = new User([
            'name'     => 'Customer',
            'email'    => 'cust3@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $customer->role      = 'user';
        $customer->is_active = true;
        $customer->save();

        $astrologer = Astrologer::create([
            'name'   => 'Archive Astro',
            'email'  => 'archive@astroconnect.com',
            'status' => 'busy',
        ]);

        $consultation = Consultation::create([
            'user_id'         => $customer->id,
            'astrologer_id'   => $astrologer->id,
            'type'            => 'chat',
            'status'          => 'ongoing',
            'per_minute_rate' => 20.00,
            'started_at'      => now(),
        ]);

        // Blocked while ongoing
        $this->actingAs($admin)
            ->delete(route('admin.astrologers.destroy', $astrologer))
            ->assertRedirect();
        $this->assertNull($astrologer->fresh()->deleted_at);

        // Allowed once completed, and consultation retains astrologer via withTrashed()
        $consultation->update(['status' => 'completed', 'ended_at' => now()]);
        $this->actingAs($admin)
            ->delete(route('admin.astrologers.destroy', $astrologer))
            ->assertRedirect(route('admin.astrologers.index'));

        $this->assertSoftDeleted('astrologers', ['id' => $astrologer->id]);
        $this->assertNotNull($consultation->fresh()->astrologer);
        $this->assertEquals('Archive Astro', $consultation->fresh()->astrologer->name);
    }
}
