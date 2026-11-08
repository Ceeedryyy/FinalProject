<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_returns_15_paginated_products_with_links_and_meta_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        Product::factory()->count(17)->recycle($user)->create();

        $response = $this->actingAs($user, 'api')->getJson('/api/v1/products');
        $nextPageUrl = $response->json('links.next');

        $response->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonStructure([
                'data' => [
                    ['type', 'id', 'attributes', 'relationships', 'links'],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => [
                    'current_page',
                    'from',
                    'last_page',
                    'links',
                    'path',
                    'per_page',
                    'to',
                    'total',
                ],
            ])
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 17);
        $this->assertIsString($nextPageUrl);
        $this->assertStringEndsWith('page=2', $nextPageUrl);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/products?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_filters_by_status_and_sorts_products_by_name_ascending(): void
    {
        $user = User::factory()->create();
        Product::factory()
            ->for($user, 'author')
            ->sequence(
                ['product' => 'Zebra', 'status' => 'A'],
                ['product' => 'Apple', 'status' => 'A'],
                ['product' => 'Mango', 'status' => 'A'],
                ['product' => 'Banana', 'status' => 'C'],
            )
            ->count(4)
            ->create();

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/products?status=A&sort=product')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.attributes.product', 'Apple')
            ->assertJsonPath('data.0.attributes.status', 'A')
            ->assertJsonPath('data.1.attributes.product', 'Mango')
            ->assertJsonPath('data.1.attributes.status', 'A')
            ->assertJsonPath('data.2.attributes.product', 'Zebra')
            ->assertJsonPath('data.2.attributes.status', 'A');
    }

    public function test_sorts_products_by_status_then_name_and_accepts_page_one(): void
    {
        $user = User::factory()->create();
        Product::factory()
            ->for($user, 'author')
            ->sequence(
                ['product' => 'Zebra', 'status' => 'C'],
                ['product' => 'Mango', 'status' => 'A'],
                ['product' => 'Apple', 'status' => 'A'],
                ['product' => 'Banana', 'status' => 'C'],
            )
            ->count(4)
            ->create();

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/products?sort=status,product&page=1')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('data.0.attributes.product', 'Apple')
            ->assertJsonPath('data.0.attributes.status', 'A')
            ->assertJsonPath('data.1.attributes.product', 'Mango')
            ->assertJsonPath('data.1.attributes.status', 'A')
            ->assertJsonPath('data.2.attributes.product', 'Banana')
            ->assertJsonPath('data.2.attributes.status', 'C')
            ->assertJsonPath('data.3.attributes.product', 'Zebra')
            ->assertJsonPath('data.3.attributes.status', 'C');
    }

    public function test_sorts_products_by_creation_time_ascending(): void
    {
        $user = User::factory()->create();
        Product::factory()
            ->for($user, 'author')
            ->sequence(
                ['product' => 'Newest', 'created_at' => '2026-01-03 00:00:00'],
                ['product' => 'Oldest', 'created_at' => '2026-01-01 00:00:00'],
                ['product' => 'Middle', 'created_at' => '2026-01-02 00:00:00'],
            )
            ->count(3)
            ->create();

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/products?sort=createdAt');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
        $this->assertSame(
            ['Oldest', 'Middle', 'Newest'],
            array_map(
                fn (array $product): string => $product['attributes']['product'],
                $response->json('data'),
            ),
        );
    }

    public function test_includes_author_details_when_requested(): void
    {
        $authenticatedUser = User::factory()->create();
        $author = User::factory()->create([
            'name' => 'Product Author',
            'email' => 'author@example.test',
        ]);
        $product = Product::factory()->for($author, 'author')->create();

        $this->actingAs($authenticatedUser, 'api')
            ->getJson('/api/v1/products?include=author')
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->getKey())
            ->assertJsonPath('data.0.includes.author.name', 'Product Author')
            ->assertJsonPath('data.0.includes.author.email', 'author@example.test')
            ->assertJsonPath(
                'data.0.includes.author.links.self',
                route('authors.show', ['author' => $author->getKey()]),
            );
    }

    public function test_omits_author_includes_when_not_requested(): void
    {
        $authenticatedUser = User::factory()->create();
        $author = User::factory()->create();
        Product::factory()->for($author, 'author')->create();

        $this->actingAs($authenticatedUser, 'api')
            ->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonMissingPath('data.0.includes');
    }

    public function test_authenticated_user_can_create_a_product(): void
    {
        $user = User::factory()->create();
        $payload = [
            'data' => [
                'attributes' => [
                    'product' => 'Desk Lamp',
                    'description' => 'An adjustable desk lamp.',
                    'status' => 'A',
                ],
                'relationships' => [
                    'user' => [
                        'data' => [
                            'id' => $user->getKey(),
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/v1/products', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'products')
            ->assertJsonPath('data.attributes.product', 'Desk Lamp')
            ->assertJsonPath('data.attributes.status', 'A')
            ->assertJsonPath('data.relationships.author.data.id', $user->getKey());
        $this->assertDatabaseHas('products', [
            'product' => 'Desk Lamp',
            'description' => 'An adjustable desk lamp.',
            'status' => 'A',
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_regular_user_can_only_create_a_product_for_their_own_user_id(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->withToken($token)
            ->postJson('/api/v1/products', [
                'data' => [
                    'attributes' => [
                        'product' => 'Desk Lamp',
                        'description' => 'An adjustable desk lamp.',
                        'status' => 'A',
                    ],
                    'relationships' => [
                        'user' => ['data' => ['id' => $anotherUser->getKey()]],
                    ],
                ],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data.relationships.user.data.id' => 'The data.relationships.user.data.id field must be '.$user->getKey().'.',
            ]);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_manager_can_create_a_product_for_their_own_user_id(): void
    {
        $manager = User::factory()->create();
        $manager->forceFill(['is_manager' => true])->save();

        $response = $this->withToken(JWTAuth::fromUser($manager))
            ->postJson('/api/v1/products', [
                'data' => [
                    'attributes' => [
                        'product' => 'Desk Lamp',
                        'description' => 'An adjustable desk lamp.',
                        'status' => 'A',
                    ],
                    'relationships' => [
                        'user' => ['data' => ['id' => $manager->getKey()]],
                    ],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.relationships.author.data.id', $manager->getKey());
        $this->assertDatabaseHas('products', [
            'product' => 'Desk Lamp',
            'user_id' => $manager->getKey(),
        ]);
    }

    public function test_product_creation_returns_all_validation_errors_for_missing_description_user_and_invalid_status(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/products', [
                'data' => [
                    'attributes' => [
                        'product' => 'Headphone',
                        'status' => 'Z',
                    ],
                ],
            ]);

        $response->assertUnprocessable()
            ->assertInvalid([
                'data.attributes.description' => 'required',
                'data.attributes.status' => 'The data.attributes.status value is invalid. Please use A, C, H, or X.',
                'data.relationships.user.data.id' => 'required',
            ]);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_put_replaces_a_product_and_returns_the_updated_product(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_manager' => true])->save();
        $product = Product::factory()->for($user, 'author')->create([
            'product' => 'Old Hammer',
            'description' => 'Original description',
            'status' => 'C',
        ]);
        $payload = [
            'data' => [
                'product' => 'Wooden Hammer',
                'description' => 'Replace via PUT',
                'status' => 'A',
            ],
            'relationships' => [
                'user' => [
                    'data' => [
                        'id' => $user->getKey(),
                    ],
                ],
            ],
        ];

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->putJson("/api/v1/products/{$product->getKey()}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.id', $product->getKey())
            ->assertJsonPath('data.attributes.product', 'Wooden Hammer')
            ->assertJsonPath('data.attributes.description', 'Replace via PUT')
            ->assertJsonPath('data.attributes.status', 'A');

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'product' => 'Wooden Hammer',
            'description' => 'Replace via PUT',
            'status' => 'A',
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_patch_updates_only_the_submitted_product_status(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->for($user, 'author')->create([
            'product' => 'Original product name',
            'description' => 'Original product description',
            'status' => 'A',
        ]);

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->patchJson("/api/v1/products/{$product->getKey()}", [
                'data' => [
                    'attributes' => [
                        'status' => 'H',
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $product->getKey())
            ->assertJsonPath('data.attributes.status', 'H')
            ->assertJsonPath('data.attributes.product', 'Original product name')
            ->assertJsonPath('data.attributes.description', 'Original product description');

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'product' => 'Original product name',
            'description' => 'Original product description',
            'status' => 'H',
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_product_owner_can_patch_the_product_name_and_receives_the_updated_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->for($user, 'author')->create([
            'product' => 'Original product name',
            'description' => 'Original product description',
            'status' => 'A',
        ]);
        $token = JWTAuth::fromUser($user);

        $response = $this->withToken($token)
            ->patchJson("/api/v1/products/{$product->getKey()}", [
                'data' => [
                    'attributes' => [
                        'product' => 'My new name',
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $product->getKey())
            ->assertJsonPath('data.attributes.product', 'My new name')
            ->assertJsonPath('data.attributes.description', 'Original product description')
            ->assertJsonPath('data.attributes.status', 'A');

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'product' => 'My new name',
            'description' => 'Original product description',
            'status' => 'A',
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_product_creation_requires_authentication(): void
    {
        $this->postJson('/api/v1/products', [])
            ->assertUnauthorized();

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_creation_rejects_an_invalid_payload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/products', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data',
                'data.attributes',
                'data.attributes.product',
                'data.attributes.description',
                'data.attributes.status',
                'data.relationships.user.data.id',
            ]);

        $this->assertDatabaseCount('products', 0);
    }

    #[DataProvider('productWriteAbilityMatrix')]
    public function test_product_write_access_matches_the_jwt_ability_matrix(
        string $method,
        bool $isManager,
        bool $ownsProduct,
        int $expectedStatus,
    ): void {
        $user = User::factory()->create();

        if ($isManager) {
            $user->forceFill(['is_manager' => true])->save();
        }

        $productOwner = $ownsProduct ? $user : User::factory()->create();
        $product = $method === 'POST'
            ? null
            : Product::factory()->for($productOwner, 'author')->create([
                'product' => 'Original product',
                'description' => 'Original description',
                'status' => 'A',
            ]);
        $token = JWTAuth::fromUser($user);
        $this->withToken($token);

        $response = match ($method) {
            'POST' => $this->postJson('/api/v1/products', [
                'data' => [
                    'attributes' => [
                        'product' => 'New product',
                        'description' => 'Created by token holder',
                        'status' => 'A',
                    ],
                    'relationships' => [
                        'user' => ['data' => ['id' => $user->getKey()]],
                    ],
                ],
            ]),
            'PUT' => $this->putJson("/api/v1/products/{$product->getKey()}", [
                'data' => [
                    'product' => 'Replaced product',
                    'description' => 'Replaced description',
                    'status' => 'C',
                ],
                'relationships' => [
                    'user' => ['data' => ['id' => $productOwner->getKey()]],
                ],
            ]),
            'PATCH' => $this->patchJson("/api/v1/products/{$product->getKey()}", [
                'data' => ['attributes' => ['status' => 'C']],
            ]),
            'DELETE' => $this->deleteJson("/api/v1/products/{$product->getKey()}"),
        };

        if ($expectedStatus === 403) {
            $response->assertForbidden();

            if ($product === null) {
                $this->assertDatabaseCount('products', 0);
            } else {
                $this->assertDatabaseHas('products', [
                    'id' => $product->getKey(),
                    'product' => 'Original product',
                    'status' => 'A',
                    'user_id' => $productOwner->getKey(),
                ]);
            }

            return;
        }

        if ($method === 'POST') {
            $response->assertCreated();
            $this->assertDatabaseHas('products', [
                'product' => 'New product',
                'user_id' => $user->getKey(),
            ]);

            return;
        }

        if ($method === 'DELETE') {
            $response->assertOk();
            $this->assertDatabaseMissing('products', ['id' => $product->getKey()]);

            return;
        }

        $response->assertOk();
        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'product' => $method === 'PUT' ? 'Replaced product' : 'Original product',
            'status' => 'C',
            'user_id' => $productOwner->getKey(),
        ]);
    }

    public static function productWriteAbilityMatrix(): array
    {
        return [
            'manager can create' => ['POST', true, true, 201],
            'regular user can create' => ['POST', false, true, 201],
            'manager can replace another users product' => ['PUT', true, false, 200],
            'regular user cannot replace their own product' => ['PUT', false, true, 403],
            'manager can patch their own product' => ['PATCH', true, true, 200],
            'regular user can patch their own product' => ['PATCH', false, true, 200],
            'manager can patch another users product' => ['PATCH', true, false, 200],
            'regular user cannot patch another users product' => ['PATCH', false, false, 403],
            'manager can delete their own product' => ['DELETE', true, true, 200],
            'regular user can delete their own product' => ['DELETE', false, true, 200],
            'manager can delete another users product' => ['DELETE', true, false, 200],
            'regular user cannot delete another users product' => ['DELETE', false, false, 403],
        ];
    }

    public function test_regular_user_cannot_transfer_product_ownership_with_patch(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $product = Product::factory()->for($user, 'author')->create();

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->patchJson("/api/v1/products/{$product->getKey()}", [
                'data' => [
                    'relationships' => [
                        'user' => ['data' => ['id' => $anotherUser->getKey()]],
                    ],
                ],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data.relationships.user.data.id' => 'The data.relationships.user.data.id field is prohibited.',
            ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_manager_can_change_product_author_with_patch(): void
    {
        $manager = User::factory()->create();
        $manager->forceFill(['is_manager' => true])->save();
        $originalAuthor = User::factory()->create();
        $newAuthor = User::factory()->create();
        $product = Product::factory()->for($originalAuthor, 'author')->create();

        $response = $this->withToken(JWTAuth::fromUser($manager))
            ->patchJson("/api/v1/products/{$product->getKey()}", [
                'data' => [
                    'relationships' => [
                        'user' => ['data' => ['id' => $newAuthor->getKey()]],
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.relationships.author.data.id', $newAuthor->getKey());
        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'user_id' => $newAuthor->getKey(),
        ]);
    }
}
