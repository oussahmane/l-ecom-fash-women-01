<?php

namespace Tests\Feature\Catalog;

use App\Catalog\ReassignCategoryProducts;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_category_keeps_french_and_arabic_names(): void
    {
        $category = Category::factory()->create([
            'name' => ['fr' => 'Robe', 'ar' => 'فستان'],
            'description' => ['fr' => 'Robes de la maison.', 'ar' => 'فساتين الدار.'],
        ]);

        $this->assertSame('Robe', $category->getTranslation('name', 'fr'));
        $this->assertSame('فستان', $category->getTranslation('name', 'ar', false));
        $this->assertSame('فساتين الدار.', $category->getTranslation('description', 'ar', false));
    }

    public function test_category_slugs_stay_unique_including_deleted_rows(): void
    {
        $first = Category::factory()->create(['slug' => 'robe']);
        $first->delete();

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        Category::factory()->create(['slug' => 'robe']);
    }

    public function test_a_category_can_be_hidden_and_shown(): void
    {
        $category = Category::factory()->create(['is_active' => true]);

        $category->update(['is_active' => false]);

        $this->assertFalse($category->fresh()->is_active);
        $this->assertFalse(Category::cachedActive()->contains('id', $category->id));

        $category->update(['is_active' => true]);

        $this->assertTrue(Category::cachedActive()->contains('id', $category->id));
    }

    public function test_the_active_category_cache_stores_ids_only(): void
    {
        config(['cache.serializable_classes' => false]);
        Cache::purge('database');
        config(['cache.default' => 'database']);

        $first = Category::factory()->create(['is_active' => true, 'sort_order' => 1]);
        $second = Category::factory()->create(['is_active' => true, 'sort_order' => 2]);

        $loaded = Category::cachedActive();
        $stored = (string) DB::table('cache')->where('key', 'like', '%active-categories%')->value('value');

        $this->assertSame([$first->id, $second->id], $loaded->pluck('id')->all());
        $this->assertStringNotContainsString('App\\Models\\Category', $stored);
        $this->assertInstanceOf(Category::class, Category::cachedActive()->first());
    }

    public function test_a_category_with_products_cannot_be_deleted_until_they_move(): void
    {
        $category = Category::factory()->create();
        $other = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        try {
            $category->delete();
            $this->fail('A category with products was deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reassign_to', $exception->errors());
        }

        $this->assertNotSoftDeleted($category);

        app(ReassignCategoryProducts::class)->delete($category, $other->id);

        $this->assertSoftDeleted($category);
        $this->assertSame($other->id, $product->fresh()->category_id);
    }

    public function test_the_category_seeder_is_repeatable(): void
    {
        $this->seed(CategorySeeder::class);
        Category::query()->where('slug', 'robe')->first()->update([
            'name' => ['fr' => 'Robes', 'ar' => 'فساتين'],
            'is_active' => false,
        ]);

        $this->seed(CategorySeeder::class);

        $this->assertSame(7, Category::query()->count());
        $this->assertSame(
            ['chemise', 'ensemble', 'jupe', 'pantalon', 'pull', 'robe', 'vest'],
            Category::query()->orderBy('slug')->pluck('slug')->all(),
        );
        $this->assertSame('Robes', Category::query()->where('slug', 'robe')->first()->getTranslation('name', 'fr'));
        $this->assertFalse(Category::query()->where('slug', 'robe')->first()->is_active);
    }

    public function test_an_administrator_can_create_a_category_from_the_panel(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->withRole('manager')->create());

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name_fr' => 'Robe',
                'name_ar' => 'فستان',
                'slug' => '',
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = Category::query()->first();

        $this->assertNotNull($category);
        $this->assertSame('robe', $category->slug);
        $this->assertSame('فستان', $category->getTranslation('name', 'ar', false));
    }
}
