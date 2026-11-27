<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class StorefrontLayoutTest extends TestCase
{
    use RefreshDatabase;
    public function test_the_homepage_renders_navigation_and_the_order_action(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee(config('store.name'), false)
            ->assertSee(__('store.nav.order'), false)
            ->assertSee('bg-rosewood', false)
            ->assertSee(__('store.collection.empty'), false);
    }

    public function test_form_controls_render_with_their_labels(): void
    {
        view()->share('errors', new ViewErrorBag);

        $html = Blade::render('<x-form.input name="phone" label="Téléphone" />');

        $this->assertStringContainsString('name="phone"', $html);
        $this->assertStringContainsString('Téléphone', $html);
    }

    public function test_the_loading_state_is_available_to_later_pages(): void
    {
        $html = Blade::render('<x-loading>Chargement</x-loading>');

        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('Chargement', $html);
    }
}
