<?php

namespace App\Filament\Resources\Users;

use App\Enums\StaffRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.administration');
    }

    public static function getModelLabel(): string
    {
        return __('admin.users.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('filament-panels::auth/pages/edit-profile.form.name.label'))
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label(__('filament-panels::auth/pages/edit-profile.form.email.label'))
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            Select::make('role')
                ->label(__('admin.users.role'))
                ->options(fn (): array => StaffRole::options())
                ->required()
                ->native(false),
            Select::make('locale')
                ->label(__('admin.locale'))
                ->options([
                    'fr' => __('store.language.fr'),
                    'ar' => __('store.language.ar'),
                ])
                ->default('fr')
                ->required()
                ->native(false),
            TextInput::make('password')
                ->label(__('admin.users.password'))
                ->password()
                ->revealable()
                ->rule(Password::default())
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state)),
            Toggle::make('is_active')
                ->label(__('admin.users.active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('filament-panels::auth/pages/edit-profile.form.name.label'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('filament-panels::auth/pages/edit-profile.form.email.label'))
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->label(__('admin.users.role'))
                    ->formatStateUsing(fn (?string $state): string => $state ? StaffRole::from($state)->label() : '—'),
                IconColumn::make('is_active')
                    ->label(__('admin.users.active'))
                    ->boolean(),
                TextColumn::make('last_login_at')
                    ->label(__('admin.users.last_login'))
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->defaultSort('name');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('roles');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
