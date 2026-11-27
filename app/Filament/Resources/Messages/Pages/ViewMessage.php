<?php

namespace App\Filament\Resources\Messages\Pages;

use App\Activity\ActivityLogger;
use App\Filament\Resources\Messages\MessageResource;
use App\Models\Message;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewMessage extends ViewRecord
{
    protected static string $resource = MessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('read')
                ->label(__('admin.messages.mark_read'))
                ->visible(fn (): bool => $this->getRecord()->status !== 'read')
                ->action(function (): void {
                    /** @var Message $message */
                    $message = $this->getRecord();
                    $message->markRead();
                    $actor = auth()->user();
                    ActivityLogger::record($actor instanceof User ? $actor : null, 'messages', 'messages.read', $message, []);
                }),
            Action::make('unread')
                ->label(__('admin.messages.mark_unread'))
                ->visible(fn (): bool => $this->getRecord()->status !== 'unread')
                ->action(fn (): mixed => $this->getRecord()->markUnread()),
            Action::make('archive')
                ->label(__('admin.messages.archive'))
                ->visible(fn (): bool => $this->getRecord()->status !== 'archived')
                ->action(function (): void {
                    /** @var Message $message */
                    $message = $this->getRecord();
                    $message->archive();
                    $actor = auth()->user();
                    ActivityLogger::record($actor instanceof User ? $actor : null, 'messages', 'messages.archived', $message, []);
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.messages.detail')->viewData(fn (): array => [
                'message' => $this->getRecord(),
            ]),
        ]);
    }
}
