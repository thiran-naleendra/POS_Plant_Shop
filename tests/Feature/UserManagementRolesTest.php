<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_users_and_cashier_cannot_access_admin_user_pages(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Manager User',
                'email' => 'manager@example.test',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => User::ROLE_MANAGER,
                'status' => true,
            ])
            ->assertRedirect(route('users.index'));

        $manager = User::query()->where('email', 'manager@example.test')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('users.update', $manager), [
                'name' => 'Updated Manager',
                'email' => 'manager@example.test',
                'password' => '',
                'password_confirmation' => '',
                'role' => User::ROLE_MANAGER,
                'status' => true,
            ])
            ->assertRedirect(route('users.index'));

        $this->actingAs($admin)
            ->patch(route('users.toggle-status', $manager))
            ->assertRedirect(route('users.index'));

        $this->assertFalse($manager->fresh()->status);

        $cashier = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'status' => true,
        ]);

        $this->actingAs($cashier)
            ->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk();

        $this->actingAs($cashier)
            ->get(route('reports.index'))
            ->assertForbidden();

        $inventoryStaff = User::factory()->create([
            'role' => User::ROLE_INVENTORY_STAFF,
            'status' => true,
        ]);

        $this->actingAs($inventoryStaff)
            ->get(route('reports.index'))
            ->assertOk();

        $this->actingAs($inventoryStaff)
            ->get(route('reports.product-stock'))
            ->assertOk();

        $this->actingAs($inventoryStaff)
            ->get(route('reports.low-stock'))
            ->assertOk();

        $this->actingAs($inventoryStaff)
            ->get(route('reports.daily-sales'))
            ->assertForbidden();
    }
}
