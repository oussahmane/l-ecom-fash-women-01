<?php

namespace Tests\Feature\Catalog;

use App\Catalog\ImageStorage;
use App\Models\Product;
use App\Models\User;
use App\Rules\CatalogImage;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\Support\Png;
use Tests\TestCase;

class CatalogSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guests_and_staff_cannot_manage_the_catalog(): void
    {
        $this->get('/admin/products')->assertRedirect('/admin/login');
        $this->get('/admin/categories')->assertRedirect('/admin/login');

        $staff = User::factory()->withRole('staff')->create();

        $this->actingAs($staff)->get('/admin/products')->assertForbidden();
        $this->actingAs($staff)->get('/admin/categories')->assertForbidden();
        $this->assertFalse($staff->can('products.manage'));
        $this->assertFalse($staff->can('categories.manage'));
    }

    public function test_a_manager_can_open_catalog_management(): void
    {
        $manager = User::factory()->withRole('manager')->create();

        $this->actingAs($manager)->get('/admin/products')->assertOk();
        $this->actingAs($manager)->get('/admin/categories')->assertOk();

        $product = Product::factory()->visible()->create();

        $this->actingAs($manager)->get('/admin/products/'.$product->id.'/edit')->assertOk();
        $this->actingAs($manager)->get('/admin/products/'.$product->id)->assertOk();
    }

    public function test_uploads_accept_only_real_images_inside_the_size_limits(): void
    {
        $productRule = new CatalogImage(requireMinEdge: true);
        $categoryRule = new CatalogImage;

        $this->assertTrue($this->passes($productRule, $this->file('piece.png', Png::make(600, 800))));
        $this->assertTrue($this->passes($categoryRule, $this->file('category.png', Png::make(80, 80))));

        $this->assertFalse($this->passes($productRule, $this->file('small.png', Png::make(80, 80))));
        $this->assertFalse($this->passes($productRule, $this->file('wide.png', Png::make(6001, 600))));
        $this->assertFalse($this->passes($productRule, UploadedFile::fake()->createWithContent('shell.php', '<?php echo "no";')));
        $this->assertFalse($this->passes($productRule, UploadedFile::fake()->createWithContent('icon.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')));
        $this->assertFalse($this->passes($productRule, UploadedFile::fake()->create('huge.png', 4097)));

        Storage::fake('uploads');
        $stored = app(ImageStorage::class)->store($this->file('piece.png', Png::make(600, 800)), 'products', true);

        $this->assertMatchesRegularExpression('/^products\/[0-9a-f-]{36}\.png$/', $stored);
        Storage::disk('uploads')->assertExists($stored);
    }

    private function file(string $name, string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    private function passes(CatalogImage $rule, UploadedFile $file): bool
    {
        return Validator::make(['image' => $file], ['image' => [$rule]])->passes();
    }
}
