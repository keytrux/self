<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecipePhotoOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_photo_order_is_saved_on_create(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $a = UploadedFile::fake()->image('a.jpg', 100, 100);
        $b = UploadedFile::fake()->image('b.jpg', 200, 200);

        $this->actingAs($user)
            ->post('/recipes', [
                'name' => 'Торт',
                'photos' => [$a, $b],
                'photo_order' => ['new-2', 'new-1'],
            ])
            ->assertRedirect();

        $recipe = Recipe::where('name', 'Торт')->firstOrFail();
        $this->assertCount(2, $recipe->media()->where('type', 'photo')->get());

        $this->assertPhotoOrder($recipe, $a, $b, 1, 0);
    }

    public function test_existing_photos_can_be_reordered_on_update(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $recipe = Recipe::create(['user_id' => $user->id, 'name' => 'Суп', 'status' => 'to_cook']);
        $a = $recipe->media()->create(['type' => 'photo', 'path' => UploadedFile::fake()->image('a.jpg')->store('recipe-photos', 'public'), 'sort_order' => 0]);
        $b = $recipe->media()->create(['type' => 'photo', 'path' => UploadedFile::fake()->image('b.jpg')->store('recipe-photos', 'public'), 'sort_order' => 1]);

        $this->actingAs($user)
            ->put("/recipes/{$recipe->id}", [
                'name' => 'Суп',
                'photo_order' => [(string) $b->id, (string) $a->id],
            ])
            ->assertRedirect();

        $this->assertSame(0, (int) $b->fresh()->sort_order);
        $this->assertSame(1, (int) $a->fresh()->sort_order);
    }

    public function test_new_photo_added_and_existing_removed_on_update(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $recipe = Recipe::create(['user_id' => $user->id, 'name' => 'Суп', 'status' => 'to_cook']);
        $a = $recipe->media()->create(['type' => 'photo', 'path' => UploadedFile::fake()->image('a.jpg')->store('recipe-photos', 'public'), 'sort_order' => 0]);
        $b = $recipe->media()->create(['type' => 'photo', 'path' => UploadedFile::fake()->image('b.jpg')->store('recipe-photos', 'public'), 'sort_order' => 1]);
        $c = UploadedFile::fake()->image('c.jpg');

        $this->actingAs($user)
            ->put("/recipes/{$recipe->id}", [
                'name' => 'Суп',
                'photos' => [$c],
                'photo_order' => [(string) $a->id, 'new-1'],
                'remove_photos' => [(string) $b->id],
            ])
            ->assertRedirect();

        $this->assertNull($b->fresh());
        $this->assertSame(0, (int) $a->fresh()->sort_order);

        $recipe->refresh();
        $newPhoto = $recipe->media()->where('type', 'photo')->where('id', '!=', $a->id)->first();
        $this->assertNotNull($newPhoto);
        $this->assertSame(1, (int) $newPhoto->sort_order);
    }

    public function test_photos_display_in_saved_order(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $recipe = Recipe::create(['user_id' => $user->id, 'name' => 'Суп', 'status' => 'to_cook']);
        $a = $recipe->media()->create(['type' => 'photo', 'path' => UploadedFile::fake()->image('a.jpg')->store('recipe-photos', 'public'), 'sort_order' => 2]);
        $b = $recipe->media()->create(['type' => 'photo', 'path' => UploadedFile::fake()->image('b.jpg')->store('recipe-photos', 'public'), 'sort_order' => 0]);
        $c = $recipe->media()->create(['type' => 'photo', 'path' => UploadedFile::fake()->image('c.jpg')->store('recipe-photos', 'public'), 'sort_order' => 1]);

        $ordered = $recipe->photos()->pluck('id')->all();

        $this->assertSame([$b->id, $c->id, $a->id], $ordered);
    }

    public function test_update_returns_json_redirect_when_ajax(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $recipe = Recipe::create(['user_id' => $user->id, 'name' => 'Суп', 'status' => 'to_cook']);
        $a = $recipe->media()->create([
            'type' => 'photo',
            'path' => UploadedFile::fake()->image('a.jpg', 50, 50)->store('recipe-photos', 'public'),
            'sort_order' => 0,
        ]);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->put("/recipes/{$recipe->id}", [
                'name' => 'Суп',
                'photo_order' => [(string) $a->id],
            ])
            ->assertStatus(200)
            ->assertJson(['redirect' => route('recipes.show', $recipe)]);

        $this->assertSame(0, (int) $a->fresh()->sort_order);
    }

    private function assertPhotoOrder(Recipe $recipe, UploadedFile $a, UploadedFile $b, int $aOrder, int $bOrder): void
    {
        foreach ($recipe->media()->where('type', 'photo')->get() as $media) {
            $content = Storage::disk('public')->get($media->path);
            if ($content === $a->getContent()) {
                $this->assertSame($aOrder, (int) $media->sort_order, 'photo a order');
            } elseif ($content === $b->getContent()) {
                $this->assertSame($bOrder, (int) $media->sort_order, 'photo b order');
            }
        }
    }
}
