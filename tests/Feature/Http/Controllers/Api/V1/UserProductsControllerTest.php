<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProductsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_only_products_owned_by_the_requested_user(): void
    {
        $authenticatedUser = User::factory()->create();
        $requestedUser = User::factory()->create();
        $anotherUser = User::factory()->create();
        $requestedUserProducts = Product::factory()
            ->for($requestedUser, 'author')
            ->sequence(
                ['product' => 'Zebra'],
                ['product' => 'Apple'],
            )
            ->count(2)
            ->create();
        Product::factory()->for($anotherUser, 'author')->create();

        $response = $this->actingAs($authenticatedUser, 'api')
            ->getJson("/api/v1/users/{$requestedUser->getKey()}/products?sort=product");

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.attributes.product', 'Apple')
            ->assertJsonPath('data.1.attributes.product', 'Zebra');
        $this->assertEqualsCanonicalizing(
            $requestedUserProducts->modelKeys(),
            array_column($response->json('data'), 'id'),
        );
    }

    public function test_returns_401_when_no_authentication_token_is_provided(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/v1/users/{$user->getKey()}/products")
            ->assertUnauthorized();
    }
}
