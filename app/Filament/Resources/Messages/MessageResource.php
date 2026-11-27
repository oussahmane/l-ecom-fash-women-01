<?php

namespace App\Filament\Resources\Messages;

use App\Activity\ActivityLogger;
use App\Filament\Resources\Messages\Pages\ListMessages;
use App\Filament\Resources\Messages\Pages\ViewMessage;
use App\Models\Message;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MessageResource extends Resource
{
    protected static ?string $model = Message::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.orders');
    }

    public static function getModelLabel(): string
    {
        return __('admin.messages.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.messages.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.orders.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.orders.phone'))->searchable(),
                TextColumn::make('email')->label(__('admin.messages.email'))->searchable(),
                TextColumn::make('subject')->label(__('admin.messages.subject'))->searchable(),
                TextColumn::make('status')
                    ->label(__('admin.orders.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('admin.messages.status.'.$state)),
                TextColumn::make('created_at')->label(__('admin.orders.placed'))->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.orders.status'))
                    ->options([
                        'unread' => __('admin.messages.status.unread'),
                        'read' => __('admin.messages.status.read'),
                        'archived' => __('admin.messages.status.archived'),
                    ]),
                Filter::make('placed')
                    ->schema([
                        \Filament\Forms\Components\DatePicker::make('from')->label(__('admin.orders.from')),
                        \Filament\Forms\Components\DatePicker::make('until')->label(__('admin.orders.until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $inner, string $date): Builder => $inner->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $inner, string $date): Builder => $inner->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('read')
                    ->label(__('admin.messages.mark_read'))
                    ->visible(fn (Message $record): bool => $record->status !== 'read')
                    ->action(function (Message $record): void {
                        $record->markRead();
                        $actor = auth()->user();
                        ActivityLogger::record($actor instanceof User ? $actor : null, 'messages', 'messages.read', $record, []);
                    }),
                Action::make('unread')
                    ->label(__('admin.messages.mark_unread'))
                    ->visible(fn (Message $record): bool => $record->status !== 'unread')
                    ->action(function (Message $record): void {
                        $record->markUnread();
                    }),
                Action::make('archive')
                    ->label(__('admin.messages.archive'))
                    ->visible(fn (Message $record): bool => $record->status !== 'archived')
                    ->action(function (Message $record): void {
                        $record->archive();
                        $actor = auth()->user();
                        ActivityLogger::record($actor instanceof User ? $actor : null, 'messages', 'messages.archived', $record, []);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMessages::route('/'),
            'view' => ViewMessage::route('/{record}'),
        ];
    }
}
