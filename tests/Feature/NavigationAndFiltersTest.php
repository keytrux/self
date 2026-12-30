<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationAndFiltersTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(User $user, string $name, bool $isPublic = false, bool $isActive = true): Product
    {
        return Product::create([
            'user_id' => $user->id,
            'name' => $name,
            'brand' => null,
            'calories' => 100,
            'protein' => 10,
            'fat' => 5,
            'carbs' => 15,
            'is_public' => $isPublic,
            'is_active' => $isActive,
        ]);
    }

    public function test_navigation_menu_order_for_admin_and_regular_user(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSeeInOrder(
                ['>Рецепты</a>', '>Приготовления</a>', '>Продукты</a>', '>Категории</a>'],
                false
            );

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSeeInOrder(['>Рецепты</a>', '>Приготовления</a>', '>Продукты</a>'], false)
            ->assertDontSee('>Категории</a>', false);
    }

    public function test_admin_can_filter_recipes_by_visibility(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();

        $publicRecipe = Recipe::create([
            'user_id' => null,
            'name' => 'Публичный рецепт фильтр',
            'is_public' => true,
        ]);
        $adminPrivate = Recipe::create([
            'user_id' => $admin->id,
            'name' => 'Личный рецепт админа',
            'is_public' => false,
        ]);
        $userPrivate = Recipe::create([
            'user_id' => $user->id,
            'name' => 'Личный рецепт пользователя',
            'is_public' => false,
        ]);

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Доступ:')
            ->assertSee('Публичные')
            ->assertSee('Непубличные')
            ->assertSee($publicRecipe->name)
            ->assertSee($adminPrivate->name)
            ->assertDontSee($userPrivate->name);

        $this->actingAs($admin)
            ->get('/?visibility=public')
            ->assertOk()
            ->assertSee($publicRecipe->name)
            ->assertDontSee($adminPrivate->name)
            ->assertDontSee($userPrivate->name);

        $this->actingAs($admin)
            ->get('/?visibility=private')
            ->assertOk()
            ->assertSee($adminPrivate->name)
            ->assertDontSee($publicRecipe->name)
            ->assertDontSee($userPrivate->name);

        $this->actingAs($user)
            ->get('/?visibility=public')
            ->assertOk()
            ->assertSee($publicRecipe->name)
            ->assertSee($userPrivate->name)
            ->assertDontSee($adminPrivate->name)
            ->assertDontSee('Доступ:');
    }

    public function test_product_filters_all_public_private_and_archived(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $public = $this->makeProduct($admin, 'Публичный продукт фильтр', true, true);
        $private = $this->makeProduct($admin, 'Личный продукт фильтр', false, true);
        $archivedPublic = $this->makeProduct($admin, 'Архивный продукт фильтр', true, false);

        $this->actingAs($admin)
            ->get('/products')
            ->assertOk()
            ->assertSee($public->name)
            ->assertSee($private->name)
            ->assertDontSee($archivedPublic->name)
            ->assertSee('Все')
            ->assertSee('Публичные')
            ->assertSee('Непубличные')
            ->assertSee('Архивные');

        $this->actingAs($admin)
            ->get('/products?filter=all')
            ->assertOk()
            ->assertSee($public->name)
            ->assertSee($private->name)
            ->assertDontSee($archivedPublic->name);

        $this->actingAs($admin)
            ->get('/products?filter=public')
            ->assertOk()
            ->assertSee($public->name)
            ->assertDontSee($private->name)
            ->assertDontSee($archivedPublic->name);

        $this->actingAs($admin)
            ->get('/products?filter=private')
            ->assertOk()
            ->assertSee($private->name)
            ->assertDontSee($public->name)
            ->assertDontSee($archivedPublic->name);

        $this->actingAs($admin)
            ->get('/products?filter=archived')
            ->assertOk()
            ->assertSee($archivedPublic->name)
            ->assertDontSee($public->name)
            ->assertDontSee($private->name)
            ->assertSee('name="filter" value="archived"', false);

        $this->actingAs($admin)
            ->get('/products?filter=public&search=Публичный')
            ->assertOk()
            ->assertSee($public->name)
            ->assertDontSee($private->name)
            ->assertDontSee($archivedPublic->name);

        $this->actingAs($admin)
            ->get('/products?include_archived=1')
            ->assertOk()
            ->assertSee($archivedPublic->name)
            ->assertDontSee($public->name)
            ->assertDontSee($private->name);
    }

    public function test_regular_user_does_not_see_product_filters_or_foreign_archived_products(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $other = User::factory()->create();
        $user = User::factory()->create();

        $adminPublicActive = $this->makeProduct($admin, 'Публичный активный админа', true, true);
        $adminPublicArchived = $this->makeProduct($admin, 'Архивный публичный админа', true, false);
        $otherActive = $this->makeProduct($other, 'Чужой личный активный', false, true);
        $otherArchived = $this->makeProduct($other, 'Чужой личный архивный', false, false);
        $ownActive = $this->makeProduct($user, 'Мой личный активный', false, true);
        $ownArchived = $this->makeProduct($user, 'Мой личный архивный', false, false);

        $this->actingAs($user)
            ->get('/products')
            ->assertOk()
            ->assertSee($adminPublicActive->name)
            ->assertSee($ownActive->name)
            ->assertDontSee($adminPublicArchived->name)
            ->assertDontSee($otherActive->name)
            ->assertDontSee($otherArchived->name)
            ->assertDontSee($ownArchived->name)
            ->assertDontSee('Непубличные')
            ->assertDontSee('Архивные');

        $this->actingAs($user)
            ->get('/products?filter=archived')
            ->assertOk()
            ->assertSee($adminPublicActive->name)
            ->assertSee($ownActive->name)
            ->assertDontSee($adminPublicArchived->name)
            ->assertDontSee($ownArchived->name);

        $this->actingAs($user)
            ->get('/products?filter=public')
            ->assertOk()
            ->assertSee($adminPublicActive->name)
            ->assertSee($ownActive->name)
            ->assertDontSee($adminPublicArchived->name)
            ->assertDontSee($otherActive->name);

        $this->actingAs($user)
            ->get('/products?include_archived=1')
            ->assertOk()
            ->assertSee($ownArchived->name)
            ->assertSee($adminPublicActive->name)
            ->assertSee($ownActive->name)
            ->assertDontSee($adminPublicArchived->name)
            ->assertDontSee($otherArchived->name);

        $this->actingAs($user)->get("/products/{$adminPublicArchived->id}")->assertNotFound();
        $this->actingAs($user)->get("/products/{$ownArchived->id}")->assertOk();
        $this->actingAs($user)->get("/products/{$adminPublicActive->id}")->assertOk();
        $this->get("/products/{$adminPublicArchived->id}")->assertNotFound();
    }
}
