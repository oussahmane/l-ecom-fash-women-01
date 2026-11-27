<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Settings\StoreSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'settings';

    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.navigation');
    }

    public function getTitle(): string
    {
        return __('admin.settings.navigation');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can('settings.manage');
    }

    public function mount(): void
    {
        $this->form->fill(app(StoreSettings::class)->formState());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.settings.business'))->schema([
                TextInput::make('general_name')->label(__('admin.settings.name'))->maxLength(120),
                Textarea::make('general_description')->label(__('admin.settings.description'))->maxLength(500),
                TextInput::make('contact_phone')->label(__('admin.settings.phone'))->maxLength(32),
                TextInput::make('contact_email')->label(__('admin.settings.email'))->email()->maxLength(255),
                Textarea::make('contact_address')->label(__('admin.settings.address'))->maxLength(500),
                TextInput::make('contact_hours')->label(__('admin.settings.hours'))->maxLength(160),
                Select::make('general_default_locale')
                    ->label(__('admin.settings.language'))
                    ->options(['fr' => __('store.language.fr'), 'ar' => __('store.language.ar')])
                    ->native(false),
                TextInput::make('currency')->label(__('admin.settings.currency'))->default('DZD')->disabled()->dehydrated(false),
            ]),
            Section::make(__('admin.settings.brand'))->schema([
                FileUpload::make('brand_logo')->label(__('admin.settings.logo'))->disk('uploads')->directory('brand')->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048),
                FileUpload::make('brand_favicon')->label(__('admin.settings.favicon'))->disk('uploads')->directory('brand')->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon'])->maxSize(512),
                FileUpload::make('seo_share_image')->label(__('admin.settings.share_image'))->disk('uploads')->directory('brand')->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096),
            ]),
            Section::make(__('admin.settings.social'))->schema([
                TextInput::make('social_facebook')->label('Facebook')->url()->maxLength(255),
                TextInput::make('social_instagram')->label('Instagram')->url()->maxLength(255),
                TextInput::make('social_tiktok')->label('TikTok')->url()->maxLength(255),
            ]),
            Section::make(__('admin.settings.website'))->schema([
                TextInput::make('seo_home_title')->label(__('admin.settings.home_title'))->maxLength(160),
                Textarea::make('seo_home_description')->label(__('admin.settings.home_description'))->maxLength(300),
                Textarea::make('pages_footer')->label(__('admin.settings.footer'))->maxLength(300),
            ]),
            Section::make(__('admin.settings.marketing'))->schema([
                TextInput::make('meta_pixel_id')->label(__('admin.settings.pixel'))->maxLength(32),
                TextInput::make('meta_capi_token')->label(__('admin.settings.capi'))->password()->revealable()->helperText(__('admin.settings.capi_help')),
            ]),
        ])->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('settings-form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Action::make('save')
                        ->label(__('admin.settings.save'))
                        ->submit('save'),
                ]),
        ]);
    }

    public function save(): void
    {
        $user = auth()->user();
        app(StoreSettings::class)->saveForm($this->form->getState(), $user instanceof User ? $user : null);
        Notification::make()->success()->title(__('admin.settings.saved'))->send();
    }
}
