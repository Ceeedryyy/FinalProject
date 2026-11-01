<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
