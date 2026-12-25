<?php

namespace Tests\Feature;

use App\Models\Preparation;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreparationsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/preparations')->assertRedirect('/login');
    }

    public function test_index_shows_only_own_preparations_sorted_newest_first(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $freshRecipe = Recipe::create(['user_id' => $user->id, 'name' => 'Свежий ужин']);
        $oldRecipe = Recipe::create(['user_id' => $user->id, 'name' => 'Старый ужин']);
        $foreignRecipe = Recipe::create(['user_id' => $other->id, 'name' => 'Чужой ужин']);

        Preparation::create([
            'recipe_id' => $oldRecipe->id,
            'user_id' => $user->id,
            'prepared_at' => '2026-08-10',
            'total_weight' => 500,
        ]);
        Preparation::create([
            'recipe_id' => $freshRecipe->id,
            'user_id' => $user->id,
            'prepared_at' => '2026-08-20',
            'total_weight' => 700,
        ]);
        Preparation::create([
            'recipe_id' => $foreignRecipe->id,
            'user_id' => $other->id,
            'prepared_at' => '2026-08-25',
            'total_weight' => 300,
        ]);

        $this->actingAs($user)
            ->get('/preparations')
            ->assertOk()
            ->assertSee('Приготовления')
            ->assertSee('Свежий ужин')
            ->assertSee('Старый ужин')
            ->assertSee('Приготовление от 20.08.2026')
            ->assertDontSee('Чужой ужин')
            ->assertSeeInOrder(['Свежий ужин', 'Старый ужин']);
    }

    public function test_index_is_paginated_newest_first(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::create(['user_id' => $user->id, 'name' => 'Рецепт для пагинации']);

        for ($day = 1; $day <= 14; $day++) {
            Preparation::create([
                'recipe_id' => $recipe->id,
                'user_id' => $user->id,
                'prepared_at' => sprintf('2026-08-%02d', $day),
                'total_weight' => 400,
            ]);
        }

        $this->actingAs($user)
            ->get('/preparations')
            ->assertOk()
            ->assertSee('Приготовление от 14.08.2026')
            ->assertSee('Приготовление от 03.08.2026')
            ->assertDontSee('Приготовление от 02.08.2026')
            ->assertDontSee('Приготовление от 01.08.2026')
            ->assertSee('page=2', false);

        $this->actingAs($user)
            ->get('/preparations?page=2')
            ->assertOk()
            ->assertSee('Приготовление от 02.08.2026')
            ->assertSee('Приготовление от 01.08.2026')
            ->assertDontSee('Приготовление от 14.08.2026');
    }
}
