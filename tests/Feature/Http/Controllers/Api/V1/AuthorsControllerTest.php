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
