<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.orders.detail')
                ->viewData(fn (): array => [
                    'order' => $this->getRecord()->load([
                        'item.product.primaryImage',
                        'histories.user',
                        'customer',
                    ]),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('transition')
                ->label(__('admin.orders.transition'))
                ->visible(fn (): bool => auth()->user()?->can('orders.update') && $this->getRecord()->status->forward() !== [])
                ->schema([
                    Select::make('status')
                        ->label(__('admin.orders.status'))
                        ->options(fn (): array => collect($this->order()->status->forward())->mapWithKeys(
                            fn (OrderStatus $status): array => [$status->value => $status->label()]
                        )->all())
                        ->required(),
                    Textarea::make('note')->label(__('admin.orders.note'))->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    app(TransitionOrderStatus::class)->transition(
                        $this->order(),
                        OrderStatus::from($data['status']),
                        auth()->user(),
                        $data['note'] ?? null,
                    );
                    $this->refreshFormData([]);
                }),
            Action::make('note')
                ->label(__('admin.orders.add_note'))
                ->visible(fn (): bool => (bool) auth()->user()?->can('orders.update'))
                ->schema([
                    Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    app(TransitionOrderStatus::class)->addNote($this->order(), auth()->user(), $data['note']);
                }),
            Action::make('correct')
                ->label(__('admin.orders.correct'))
                ->visible(fn (): bool => (bool) auth()->user()?->can('orders.correct'))
                ->schema([
                    Select::make('status')
                        ->label(__('admin.orders.status'))
                        ->options(fn (): array => collect(OrderStatus::cases())
                            ->reject(fn (OrderStatus $status): bool => $status === $this->order()->status)
                            ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => $status->label()])
                            ->all())
                        ->required(),
                    Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    app(TransitionOrderStatus::class)->transition(
                        $this->order(),
                        OrderStatus::from($data['status']),
                        auth()->user(),
                        $data['note'],
                        corrective: true,
                    );
                }),
        ];
    }

    private function order(): Order
    {
        /** @var Order $order */
        $order = $this->getRecord();

        return $order;
    }
}
