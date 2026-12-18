<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user', string $name = 'Usuário Teste'): User
    {
        return User::create([
            'name' => $name,
            'email' => uniqid('user_admin_test_', true) . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    public function test_only_admins_can_list_users_and_change_roles(): void
    {
        $admin = $this->makeUser('admin', 'Admin');
        $moderator = $this->makeUser('moderator', 'Moderador');
        $regular = $this->makeUser('user', 'Usuário comum');

        Sanctum::actingAs($moderator);
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->putJson("/api/admin/users/{$regular->id}/role", ['role' => 'admin'])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/users')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/admin/users?role=moderator')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $moderator->id);
        $this->getJson('/api/admin/users?search=Usuário comum')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', $regular->email);
    }

    public function test_admin_can_change_another_users_role_but_not_own_role_or_delete_self(): void
    {
        $admin = $this->makeUser('admin', 'Admin');
        $target = $this->makeUser('user', 'Alvo');
        Sanctum::actingAs($admin);

        $this->putJson("/api/admin/users/{$target->id}/role", ['role' => 'moderator'])
            ->assertOk()
            ->assertJsonPath('user.role', 'moderator');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'moderator']);

        $this->putJson("/api/admin/users/{$target->id}/role", ['role' => 'invalid'])->assertUnprocessable();
        $this->putJson("/api/admin/users/{$admin->id}/role", ['role' => 'moderator'])->assertUnprocessable();
        $this->deleteJson("/api/admin/users/{$admin->id}")->assertUnprocessable();
    }

    public function test_admin_can_delete_another_user(): void
    {
        $admin = $this->makeUser('admin', 'Admin');
        $target = $this->makeUser('user', 'Alvo');
        $target->createToken('target-token');
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/admin/users/{$target->id}")->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $target->id,
            'tokenable_type' => User::class,
        ]);
    }
}
