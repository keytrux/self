<?php

namespace Tests\Feature;

use App\Models\Preparation;
use App\Models\PreparationIngredient;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngredientOrderTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(User $user, string $name): Product
    {
        return Product::create([
            'user_id' => $user->id,
            'name' => $name,
            'brand' => null,
            'calories' => 100,
            'protein' => 10,
            'fat' => 5,
            'carbs' => 15,
        ]);
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function makeRecipe(User $user, array $products): Recipe
    {
        $recipe = Recipe::create([
            'user_id' => $user->id,
            'name' => 'Order Test Recipe',
        ]);

        foreach (array_values($products) as $order => $product) {
            $recipe->ingredients()->create([
                'product_id' => $product->id,
                'amount' => 100 + $order,
                'unit' => 'g',
                'sort_order' => $order,
            ]);
        }

        return $recipe;
    }

    private function makePreparation(User $user, Recipe $recipe, array $products): Preparation
    {
        $preparation = Preparation::create([
            'recipe_id' => $recipe->id,
            'user_id' => $user->id,
            'prepared_at' => '2026-08-15',
            'total_weight' => 500,
        ]);

        foreach (array_values($products) as $order => $product) {
            PreparationIngredient::create([
                'preparation_id' => $preparation->id,
                'product_id' => $product->id,
                'amount' => 100 + $order,
                'unit' => 'g',
                'sort_order' => $order,
                'calories' => $product->calories,
                'protein' => $product->protein,
                'fat' => $product->fat,
                'carbs' => $product->carbs,
            ]);
        }

        return $preparation;
    }

    public function test_recipe_store_and_update_persist_ingredient_order(): void
    {
        $user = User::factory()->create();
        $alpha = $this->makeProduct($user, 'Ingredient Alpha');
        $beta = $this->makeProduct($user, 'Ingredient Beta');
        $gamma = $this->makeProduct($user, 'Ingredient Gamma');

        $this->actingAs($user)
            ->post('/recipes', [
                'name' => 'Custom Order Recipe',
                'ingredients' => [
                    ['product_id' => $beta->id, 'amount' => 200, 'unit' => 'g'],
                    ['product_id' => $gamma->id, 'amount' => 300, 'unit' => 'g'],
                    ['product_id' => $alpha->id, 'amount' => 100, 'unit' => 'g'],
                ],
            ])
            ->assertRedirect();

        $recipe = Recipe::where('name', 'Custom Order Recipe')->firstOrFail();
        $this->assertSame(
            [$beta->id, $gamma->id, $alpha->id],
            $recipe->ingredients()->pluck('product_id')->all()
        );
        $this->assertSame(
            [0, 1, 2],
            $recipe->ingredients()->pluck('sort_order')->map(fn ($order) => (int) $order)->all()
        );

        $this->actingAs($user)
            ->put("/recipes/{$recipe->id}", [
                'name' => $recipe->name,
                'ingredients' => [
                    ['product_id' => $gamma->id, 'amount' => 330, 'unit' => 'g'],
                    ['product_id' => $alpha->id, 'amount' => 110, 'unit' => 'g'],
                    ['product_id' => $beta->id, 'amount' => 220, 'unit' => 'g'],
                ],
            ])
            ->assertRedirect("/recipes/{$recipe->id}");

        $updated = $recipe->fresh();
        $this->assertSame(
            [$gamma->id, $alpha->id, $beta->id],
            $updated->ingredients()->pluck('product_id')->all()
        );
        $this->assertSame(
            [0, 1, 2],
            $updated->ingredients()->pluck('sort_order')->map(fn ($order) => (int) $order)->all()
        );

        $this->actingAs($user)
            ->get("/recipes/{$recipe->id}")
            ->assertOk()
            ->assertSeeInOrder([$gamma->name, $alpha->name, $beta->name]);
    }

    public function test_preparation_inherits_and_persists_its_own_ingredient_order(): void
    {
        $user = User::factory()->create();
        $alpha = $this->makeProduct($user, 'Ingredient Alpha');
        $beta = $this->makeProduct($user, 'Ingredient Beta');
        $gamma = $this->makeProduct($user, 'Ingredient Gamma');
        $recipe = $this->makeRecipe($user, [$alpha, $beta, $gamma]);

        $this->actingAs($user)
            ->get("/recipes/{$recipe->id}/preparations/create")
            ->assertOk()
            ->assertSeeInOrder([$alpha->name, $beta->name, $gamma->name]);

        $this->actingAs($user)
            ->post("/recipes/{$recipe->id}/preparations", [
                'prepared_at' => '2026-08-16',
                'total_weight' => 500,
                'notes' => null,
                'ingredients' => [
                    ['product_id' => $gamma->id, 'amount' => 300, 'unit' => 'g'],
                    ['product_id' => $alpha->id, 'amount' => 100, 'unit' => 'g'],
                    ['product_id' => $beta->id, 'amount' => 200, 'unit' => 'g'],
                ],
            ])
            ->assertRedirect();

        $preparation = Preparation::where('recipe_id', $recipe->id)->firstOrFail();

        $this->assertSame(
            [$gamma->id, $alpha->id, $beta->id],
            $preparation->ingredients()->pluck('product_id')->all()
        );
        $this->assertSame(
            [0, 1, 2],
            $preparation->ingredients()->pluck('sort_order')->map(fn ($order) => (int) $order)->all()
        );
        $this->assertSame(
            [$alpha->id, $beta->id, $gamma->id],
            $recipe->ingredients()->pluck('product_id')->all()
        );

        $this->actingAs($user)
            ->get("/preparations/{$preparation->id}")
            ->assertOk()
            ->assertSeeInOrder([$gamma->name, $alpha->name, $beta->name]);

        $this->actingAs($user)
            ->get("/preparations/{$preparation->id}/edit")
            ->assertOk()
            ->assertSeeInOrder([$gamma->name, $alpha->name, $beta->name]);

        $this->actingAs($user)
            ->put("/preparations/{$preparation->id}", [
                'prepared_at' => '2026-08-16',
                'total_weight' => 500,
                'notes' => null,
                'ingredients' => [
                    ['product_id' => $beta->id, 'amount' => 210, 'unit' => 'g'],
                    ['product_id' => $gamma->id, 'amount' => 310, 'unit' => 'g'],
                    ['product_id' => $alpha->id, 'amount' => 110, 'unit' => 'g'],
                ],
            ])
            ->assertRedirect("/preparations/{$preparation->id}");

        $updated = $preparation->fresh();
        $this->assertSame(
            [$beta->id, $gamma->id, $alpha->id],
            $updated->ingredients()->pluck('product_id')->all()
        );
        $this->assertSame(
            [0, 1, 2],
            $updated->ingredients()->pluck('sort_order')->map(fn ($order) => (int) $order)->all()
        );
        $this->assertSame(
            [$alpha->id, $beta->id, $gamma->id],
            $recipe->ingredients()->pluck('product_id')->all()
        );
    }

    public function test_ingredient_forms_render_reorder_controls_and_hints(): void
    {
        $user = User::factory()->create();
        $alpha = $this->makeProduct($user, 'Ingredient Alpha');
        $beta = $this->makeProduct($user, 'Ingredient Beta');
        $recipe = $this->makeRecipe($user, [$alpha, $beta]);
        $preparation = $this->makePreparation($user, $recipe, [$alpha, $beta]);

        $urls = [
            '/recipes/create',
            "/recipes/{$recipe->id}/edit",
            "/recipes/{$recipe->id}/preparations/create",
            "/preparations/{$preparation->id}/edit",
        ];

        foreach ($urls as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('data-move-ingredient="up"', false)
                ->assertSee('data-move-ingredient="down"', false)
                ->assertSee('data-remove-ingredient', false)
                ->assertSee('ingredient-drag-handle', false)
                ->assertSee('draggable="true"', false)
                ->assertSee('Перетащите, чтобы изменить порядок', false)
                ->assertSee('data-ingredient-reorder-status', false)
                ->assertSee('refreshIngredientRows', false)
                ->assertSee('Новый ингредиент добавляется в начало списка', false);
        }
    }
}
