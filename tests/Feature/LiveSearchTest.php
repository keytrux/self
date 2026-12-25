<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_index_renders_live_search_markup(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/products')
            ->assertOk()
            ->assertSee('data-search-form', false)
            ->assertSee('data-search-input', false)
            ->assertSee('data-results-target="#products-results"', false)
            ->assertSee('id="products-results"', false)
            ->assertDontSee('data-debounce-submit', false);
    }

    public function test_products_ajax_search_returns_partial_without_layout(): void
    {
        $user = User::factory()->create();

        Product::create([
            'user_id' => $user->id, 'name' => 'Куриная грудка', 'brand' => null,
            'calories' => 110, 'protein' => 23, 'fat' => 2, 'carbs' => 0,
        ]);
        Product::create([
            'user_id' => $user->id, 'name' => 'Гречка', 'brand' => null,
            'calories' => 340, 'protein' => 12, 'fat' => 3, 'carbs' => 60,
        ]);

        $this->actingAs($user)
            ->get('/products?search=Кур', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Куриная грудка')
            ->assertDontSee('Гречка')
            ->assertDontSee('<!DOCTYPE html>', false)
            ->assertDontSee('<nav', false);

        $this->actingAs($user)
            ->get('/products?search=Кур')
            ->assertOk()
            ->assertSee('Куриная грудка')
            ->assertDontSee('Гречка')
            ->assertSee('<!DOCTYPE html>', false);
    }

    public function test_recipes_index_renders_live_search_markup(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('data-search-form', false)
            ->assertSee('data-search-input', false)
            ->assertSee('data-results-target="#recipes-results"', false)
            ->assertSee('id="recipes-results"', false)
            ->assertDontSee('data-debounce-submit', false);
    }

    public function test_recipes_ajax_search_returns_partial_without_layout(): void
    {
        $user = User::factory()->create();

        $chicken = Recipe::create(['user_id' => $user->id, 'name' => 'Курица по-французски']);
        Recipe::create(['user_id' => $user->id, 'name' => 'Грибной суп']);

        $this->actingAs($user)
            ->get('/?search=Кур', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Курица по-французски')
            ->assertDontSee('Грибной суп')
            ->assertDontSee('<!DOCTYPE html>', false)
            ->assertDontSee('<nav', false);

        $this->actingAs($user)
            ->get('/?search=Кур')
            ->assertOk()
            ->assertSee('Курица по-французски')
            ->assertDontSee('Грибной суп')
            ->assertSee('<!DOCTYPE html>', false);

        $this->assertNotNull($chicken);
    }
}
