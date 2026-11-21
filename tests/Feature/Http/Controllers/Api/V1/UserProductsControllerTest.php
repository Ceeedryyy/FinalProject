<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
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

    public function test_creates_a_product_for_the_user_in_the_url_without_an_author_in_the_body(): void
    {
        $user = User::factory()->create();
        $payload = [
            'data' => [
                'attributes' => [
                    'product' => 'Desk Lamp',
                    'description' => 'An adjustable desk lamp.',
                    'status' => 'A',
                ],
            ],
        ];

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->postJson("/api/v1/users/{$user->getKey()}/products", $payload);

        $response->assertCreated()
            ->assertJsonPath('data.attributes.product', 'Desk Lamp')
            ->assertJsonPath('data.relationships.author.data.id', $user->getKey());
        $this->assertDatabaseHas('products', [
            'product' => 'Desk Lamp',
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_regular_user_cannot_create_a_product_for_another_user(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->postJson("/api/v1/users/{$anotherUser->getKey()}/products", [
                'data' => [
                    'attributes' => [
                        'product' => 'Desk Lamp',
                        'description' => 'An adjustable desk lamp.',
                        'status' => 'A',
                    ],
                ],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'user' => 'The user field must be '.$user->getKey().'.',
            ]);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_only_a_manager_can_replace_a_nested_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->for($user, 'author')->create();
        $payload = [
            'data' => [
                'product' => 'Replacement Product',
                'description' => 'Replaced by a manager.',
                'status' => 'C',
            ],
        ];

        $this->withToken(JWTAuth::fromUser($user))
            ->postJson("/api/v1/users/{$user->getKey()}/products/{$product->getKey()}", $payload)
            ->assertForbidden();

        $manager = User::factory()->create();
        $manager->forceFill(['is_manager' => true])->save();

        $this->withToken(JWTAuth::fromUser($manager))
            ->postJson("/api/v1/users/{$user->getKey()}/products/{$product->getKey()}", $payload)
            ->assertOk()
            ->assertJsonPath('data.attributes.product', 'Replacement Product');

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'product' => 'Replacement Product',
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_owner_can_delete_a_nested_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->for($user, 'author')->create();

        $this->withToken(JWTAuth::fromUser($user))
            ->deleteJson("/api/v1/users/{$user->getKey()}/products/{$product->getKey()}")
            ->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $product->getKey()]);
    }

    public function test_nested_delete_returns_404_for_a_product_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $product = Product::factory()->for($anotherUser, 'author')->create();

        $this->withToken(JWTAuth::fromUser($user))
            ->deleteJson("/api/v1/users/{$user->getKey()}/products/{$product->getKey()}")
            ->assertNotFound();

        $this->assertModelExists($product);
    }
}
