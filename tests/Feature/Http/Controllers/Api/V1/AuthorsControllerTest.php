<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_paginated_authors_who_have_products(): void
    {
        $authenticatedUser = User::factory()->create();
        $authors = User::factory()->count(17)->create();
        foreach ($authors as $author) {
            Product::factory()->for($author, 'author')->create();
        }
        $userWithoutProducts = User::factory()->create();

        $response = $this->actingAs($authenticatedUser, 'api')
            ->getJson('/api/v1/authors');

        $response->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonStructure([
                'data' => [
                    ['type', 'id', 'attributes', 'links'],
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
        $this->assertNotContains(
            $userWithoutProducts->getKey(),
            array_column($response->json('data'), 'id'),
        );

        $this->actingAs($authenticatedUser, 'api')
            ->getJson('/api/v1/authors?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_filters_authors_by_name_and_sorts_them_ascending(): void
    {
        $authenticatedUser = User::factory()->create();
        $zara = User::factory()->create(['name' => 'Zara']);
        $alice = User::factory()->create(['name' => 'Alice']);
        $colin = User::factory()->create(['name' => 'Colin']);
        $brian = User::factory()->create(['name' => 'Brian']);

        Product::factory()->for($zara, 'author')->create();
        Product::factory()->for($alice, 'author')->create();
        Product::factory()->for($colin, 'author')->create();
        Product::factory()->for($brian, 'author')->create();

        $response = $this->actingAs($authenticatedUser, 'api')
            ->getJson('/api/v1/authors?sort=name&name=*a*');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3);
        $this->assertSame(
            ['Alice', 'Brian', 'Zara'],
            array_map(
                fn (array $author): string => $author['attributes']['name'],
                $response->json('data'),
            ),
        );
    }

    public function test_returns_one_author_who_has_products(): void
    {
        $authenticatedUser = User::factory()->create();
        $author = User::factory()->create();
        Product::factory()->for($author, 'author')->create();

        $this->actingAs($authenticatedUser, 'api')
            ->getJson("/api/v1/authors/{$author->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.id', $author->getKey())
            ->assertJsonPath('data.attributes.name', $author->name);
    }

    public function test_includes_author_products_when_requested(): void
    {
        $authenticatedUser = User::factory()->create();
        $author = User::factory()->create();
        $products = Product::factory()
            ->count(2)
            ->for($author, 'author')
            ->sequence(
                ['product' => 'First Author Product'],
                ['product' => 'Second Author Product'],
            )
            ->create();

        $this->actingAs($authenticatedUser, 'api')
            ->getJson("/api/v1/authors/{$author->getKey()}?include=products")
            ->assertOk()
            ->assertJsonCount(2, 'data.includes')
            ->assertJsonPath('data.includes.0.id', $products[0]->getKey())
            ->assertJsonPath('data.includes.0.attributes.product', 'First Author Product')
            ->assertJsonPath('data.includes.1.id', $products[1]->getKey())
            ->assertJsonPath('data.includes.1.attributes.product', 'Second Author Product');
    }

    public function test_includes_author_products_in_the_index_when_requested(): void
    {
        $authenticatedUser = User::factory()->create();
        $author = User::factory()->create();
        Product::factory()
            ->count(2)
            ->for($author, 'author')
            ->create();

        $this->actingAs($authenticatedUser, 'api')
            ->getJson('/api/v1/authors?include=products')
            ->assertOk()
            ->assertJsonPath('data.0.id', $author->getKey())
            ->assertJsonCount(2, 'data.0.includes');
    }

    public function test_returns_404_for_a_user_without_products(): void
    {
        $authenticatedUser = User::factory()->create();
        $userWithoutProducts = User::factory()->create();

        $this->actingAs($authenticatedUser, 'api')
            ->getJson("/api/v1/authors/{$userWithoutProducts->getKey()}")
            ->assertNotFound();
    }

    public function test_returns_401_when_no_authentication_token_is_provided(): void
    {
        $this->getJson('/api/v1/authors')->assertUnauthorized();
    }
}
