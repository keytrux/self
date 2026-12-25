<?php

namespace Tests\Feature;

use App\Models\Preparation;
use App\Models\PreparationIngredient;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UxImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(User $user, array $overrides = []): Product
    {
        return Product::create($overrides + [
            'user_id' => $user->id,
            'name' => 'Куриная грудка',
            'brand' => null,
            'calories' => 110,
            'protein' => 23,
            'fat' => 2,
            'carbs' => 0,
        ]);
    }

    public function test_products_search_returns_full_kbju_fields(): void
    {
        $user = User::factory()->create();
        $this->makeProduct($user);

        $response = $this->actingAs($user)
            ->getJson('/products/search?q=Кур')
            ->assertOk();

        $data = $response->json();

        $this->assertCount(1, $data);
        $this->assertSame('Куриная грудка', $data[0]['name']);
        $this->assertEquals(110, $data[0]['calories']);
        $this->assertEquals(23, $data[0]['protein']);
        $this->assertEquals(2, $data[0]['fat']);
        $this->assertEquals(0, $data[0]['carbs']);
    }

    public function test_recipe_forms_render_live_nutrition_and_draft_markup(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct($user);
        $recipe = Recipe::create(['user_id' => $user->id, 'name' => 'Курица']);
        RecipeIngredient::create([
            'recipe_id' => $recipe->id,
            'product_id' => $product->id,
            'amount' => 200,
            'unit' => 'g',
        ]);

        $this->actingAs($user)
            ->get('/recipes/create')
            ->assertOk()
            ->assertSee('data-draft-key="recipe-create"', false)
            ->assertSee('data-draft-notice', false)
            ->assertSee('data-draft-status', false)
            ->assertSee('data-nutrition-preview', false)
            ->assertSee('data-nutrition-mode="recipe"', false)
            ->assertSee('data-kbju-total="calories"', false);

        $this->actingAs($user)
            ->get("/recipes/{$recipe->id}/edit")
            ->assertOk()
            ->assertSee('data-draft-key="recipe-edit-' . $recipe->id . '"', false)
            ->assertSee('data-nutrition-preview', false)
            ->assertSee('data-nutrition-mode="recipe"', false)
            ->assertSee('data-calories="110"', false)
            ->assertSee('data-protein="23"', false)
            ->assertSee('data-fat="2"', false)
            ->assertSee('data-carbs="0"', false);
    }

    public function test_preparation_forms_render_live_nutrition_with_per100_and_draft_markup(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct($user);
        $recipe = Recipe::create(['user_id' => $user->id, 'name' => 'Курица']);
        RecipeIngredient::create([
            'recipe_id' => $recipe->id,
            'product_id' => $product->id,
            'amount' => 200,
            'unit' => 'g',
        ]);

        $preparation = Preparation::create([
            'recipe_id' => $recipe->id,
            'user_id' => $user->id,
            'prepared_at' => '2026-08-15',
            'total_weight' => 180,
        ]);
        PreparationIngredient::create([
            'preparation_id' => $preparation->id,
            'product_id' => $product->id,
            'amount' => 200,
            'unit' => 'g',
            'calories' => 110,
            'protein' => 23,
            'fat' => 2,
            'carbs' => 0,
        ]);

        $this->actingAs($user)
            ->get("/recipes/{$recipe->id}/preparations/create")
            ->assertOk()
            ->assertSee('data-draft-key="preparation-create-' . $recipe->id . '"', false)
            ->assertSee('data-nutrition-preview', false)
            ->assertSee('data-nutrition-mode="preparation"', false)
            ->assertSee('data-kbju-per100="calories"', false)
            ->assertSee('data-calories="110"', false);

        $this->actingAs($user)
            ->get("/preparations/{$preparation->id}/edit")
            ->assertOk()
            ->assertSee('data-draft-key="preparation-edit-' . $preparation->id . '"', false)
            ->assertSee('data-nutrition-preview', false)
            ->assertSee('data-nutrition-mode="preparation"', false)
            ->assertSee('data-kbju-per100="calories"', false)
            ->assertSee('data-calories="110"', false);
    }

    public function test_preparation_show_renders_live_portion_calculator_markup(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct($user);
        $recipe = Recipe::create(['user_id' => $user->id, 'name' => 'Курица']);
        $preparation = Preparation::create([
            'recipe_id' => $recipe->id,
            'user_id' => $user->id,
            'prepared_at' => '2026-08-15',
            'total_weight' => 180,
        ]);
        PreparationIngredient::create([
            'preparation_id' => $preparation->id,
            'product_id' => $product->id,
            'amount' => 200,
            'unit' => 'g',
            'calories' => 110,
            'protein' => 23,
            'fat' => 2,
            'carbs' => 0,
        ]);

        $this->actingAs($user)
            ->get("/preparations/{$preparation->id}")
            ->assertOk()
            ->assertSee('id="portion-weight"', false)
            ->assertSee('id="portion-calculate"', false)
            ->assertSee('data-portion-preset="50"', false)
            ->assertSee('data-portion-preset="100"', false)
            ->assertSee('data-portion-preset="150"', false)
            ->assertSee('data-portion-preset="200"', false)
            ->assertSee("kbju.portionWeight", false)
            ->assertSee("addEventListener('input', calculatePortion)", false);
    }

    public function test_index_pages_render_search_clear_and_helpful_empty_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/products')
            ->assertOk()
            ->assertSee('data-search-clear', false)
            ->assertSee('aria-label="Очистить поиск"', false);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('data-search-clear', false)
            ->assertSee('aria-label="Очистить поиск"', false);

        $this->actingAs($user)
            ->get('/preparations')
            ->assertOk()
            ->assertSee('Приготовлений пока нет')
            ->assertSee('К рецептам');
    }
}
