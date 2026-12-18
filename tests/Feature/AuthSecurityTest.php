<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Usuário de Teste',
            'email' => uniqid('user_', true).'@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);
    }

    public function test_registration_returns_a_token_and_allows_immediate_access(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Novo Usuário',
            'email' => 'novo@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['user', 'token']);

        $this->withToken($response->json('token'))
            ->getJson('/api/quizzes')
            ->assertOk();
    }

    public function test_user_can_login_and_access_quiz_data_without_email_verification(): void
    {
        $user = $this->makeUser();

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertOk()->assertJsonStructure(['token', 'user']);

        $this->assertNull($user->email_verified_at);

        $this->withToken($login->json('token'))
            ->getJson('/api/stats')
            ->assertOk();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = $this->makeUser();

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertOk();

        $token = $login->json('token');

        $this->withToken($token)->getJson('/api/quizzes')->assertOk();
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // No mesmo processo de teste o guard pode manter o usuário em cache;
        // em uma nova requisição real o token revogado não autentica.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/quizzes')->assertUnauthorized();
    }

    public function test_logging_in_again_does_not_revoke_other_sessions(): void
    {
        $user = $this->makeUser();
        $credentials = [
            'email' => $user->email,
            'password' => 'password123',
        ];

        $firstToken = $this->postJson('/api/auth/login', $credentials)
            ->assertOk()
            ->json('token');

        $this->withToken($firstToken)->getJson('/api/quizzes')->assertOk();
        $this->app['auth']->forgetGuards();

        $secondToken = $this->postJson('/api/auth/login', $credentials)
            ->assertOk()
            ->json('token');

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->app['auth']->forgetGuards();
        $this->withToken($firstToken)->getJson('/api/quizzes')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($secondToken)->getJson('/api/quizzes')->assertOk();
    }

    public function test_command_revokes_all_tokens(): void
    {
        $user = $this->makeUser();
        $user->createToken('device-a');
        $user->createToken('device-b');

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->artisan('auth:revoke-all-tokens --force')->assertSuccessful();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_can_delete_their_account_without_affecting_other_users(): void
    {
        $user = $this->makeUser();
        $otherUser = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;
        $otherUser->createToken('other-device');

        $this->withToken($token)->deleteJson('/api/account')->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $otherUser->id]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $otherUser->id]);
    }
}
