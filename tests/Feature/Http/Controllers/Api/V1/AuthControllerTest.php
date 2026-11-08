<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_login_returns_a_token_with_manager_abilities(): void
    {
        $manager = User::factory()->create([
            'email' => 'manager@manager.com',
            'password' => 'password',
        ]);
        $manager->forceFill(['is_manager' => true])->save();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'manager@manager.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login successful')
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonStructure([
                'data' => ['access_token', 'token_type', 'expires_in'],
            ]);

        $accessToken = $response->json('data.access_token');
        $this->assertIsString($accessToken);
        $this->assertNotSame('', $accessToken);

        JWTAuth::setToken($accessToken);
        $this->assertSame([
            'product:create',
            'product:update',
            'product:replace',
            'product:delete',
            'user:create',
            'user:update',
            'user:replace',
            'user:delete',
        ], JWTAuth::getPayload()->get('abilities'));
    }

    public function test_regular_user_login_returns_a_token_with_own_product_abilities(): void
    {
        User::factory()->create([
            'email' => 'regular@example.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'regular@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login successful')
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonStructure([
                'data' => ['access_token', 'token_type', 'expires_in'],
            ]);

        $accessToken = $response->json('data.access_token');
        $this->assertIsString($accessToken);
        $this->assertNotSame('', $accessToken);

        JWTAuth::setToken($accessToken);
        $this->assertSame([
            'product:own:create',
            'product:own:update',
            'product:own:delete',
        ], JWTAuth::getPayload()->get('abilities'));
    }
}
