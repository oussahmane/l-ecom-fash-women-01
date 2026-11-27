<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('admin.orders.export'))
                ->action(function (): StreamedResponse {
                    $orders = $this->getFilteredTableQuery()->with('item')->get();

                    return response()->streamDownload(function () use ($orders): void {
                        $handle = fopen('php://output', 'w');
                        fputcsv($handle, ['reference', 'customer', 'phone', 'product', 'variant', 'quantity', 'subtotal', 'delivery_fee', 'total', 'status', 'wilaya', 'date', 'delivered_at']);

                        foreach ($orders as $order) {
                            /** @var Order $order */
                            fputcsv($handle, [
                                $order->reference,
                                $order->customer_name,
                                $order->customer_phone,
                                $order->item?->product_name,
                                trim(($order->item?->size ?? '').' '.($order->item?->color_label ?? '')),
                                $order->item?->quantity,
                                $order->subtotal,
                                $order->delivery_fee,
                                $order->total,
                                $order->status->value,
                                $order->wilaya_name,
                                $order->created_at?->toDateTimeString(),
                                $order->delivered_at?->toDateTimeString(),
                            ]);
                        }

                        fclose($handle);
                    }, 'orders.csv', ['Content-Type' => 'text/csv']);
                }),
        ];
    }
}
