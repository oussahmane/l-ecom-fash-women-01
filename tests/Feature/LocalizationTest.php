<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_french_homepage_uses_ltr_and_french_copy(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee('lang="fr"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Des vêtements pensés pour les femmes.', false)
            ->assertSee('href="'.url('/ar').'"', false);
    }

    public function test_arabic_homepage_uses_rtl_and_arabic_copy(): void
    {
        $this->get('/ar')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('ملابس تُختار للنساء.', false)
            ->assertSee('font-arabic', false);
    }

    public function test_language_switch_keeps_the_current_page(): void
    {
        $this->get('/fr?collection=robes')
            ->assertOk()
            ->assertSee('/ar?collection=robes', false);
    }

    public function test_root_follows_the_saved_locale(): void
    {
        $this->withCookie('locale', 'ar')
            ->get('/')
            ->assertRedirect('/ar');
    }

    public function test_an_unknown_locale_is_not_found(): void
    {
        $this->get('/de')->assertNotFound();
    }

    public function test_a_missing_page_keeps_the_locale_of_its_prefix(): void
    {
        $this->get('/fr/introuvable')
            ->assertNotFound()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Cette page est introuvable', false);

        $this->get('/ar/introuvable')
            ->assertNotFound()
            ->assertSee('dir="rtl"', false)
            ->assertSee('هذه الصفحة غير موجودة', false);
    }

    public function test_french_validation_messages_are_translated(): void
    {
        app()->setLocale('fr');

        $validator = Validator::make(['email' => ''], ['email' => 'required']);

        $this->assertSame(
            'Le champ email est obligatoire.',
            $validator->errors()->first('email'),
        );
    }

    public function test_arabic_validation_messages_are_translated(): void
    {
        app()->setLocale('ar');

        $validator = Validator::make(['email' => ''], ['email' => 'required']);

        $this->assertSame(
            'حقل email مطلوب.',
            $validator->errors()->first('email'),
        );
    }
}
