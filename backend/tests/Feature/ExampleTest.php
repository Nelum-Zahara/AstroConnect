<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Root path is forbidden for guests and non-admin users.
     */
    public function test_root_is_forbidden_for_guests(): void
    {
        $response = $this->get('/');

        $response->assertStatus(403);
    }

    public function test_root_is_forbidden_for_non_admin_users(): void
    {
        $user = new User([
            'name'     => 'Regular User',
            'email'    => 'user@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $user->role      = 'user';
        $user->is_active = true;
        $user->save();

        $this->actingAs($user)
            ->get('/')
            ->assertStatus(403);
    }

    public function test_root_redirects_to_admin_dashboard_for_active_admin(): void
    {
        $admin = new User([
            'name'     => 'Admin',
            'email'    => 'admin@astroconnect.com',
            'password' => Hash::make('admin1234'),
        ]);
        $admin->role      = 'admin';
        $admin->is_active = true;
        $admin->save();

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(route('admin.dashboard'));
    }
}
