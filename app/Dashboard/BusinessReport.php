<?php

namespace App\Dashboard;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class BusinessReport
{
    public function __construct(public Carbon $from, public Carbon $until) {}

    /**
     * @param  array<string, mixed>|null  $filters
     */
    public static function fromFilters(?array $filters = null): self
    {
        [$from, $until] = DashboardPeriod::between($filters);

        return new self($from, $until);
    }

    /**
     * @return array<string, int>
     */
    public function orderCounts(): array
    {
        $counts = Order::query()
            ->whereBetween('created_at', [$this->from, $this->until])
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $result = ['total' => 0];

        foreach (OrderStatus::cases() as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
            $result['total'] += $result[$status->value];
        }

        return $result;
    }

    public function deliveredRevenue(?Carbon $from = null, ?Carbon $until = null): string
    {
        return Order::deliveredRevenue($from ?? $this->from, $until ?? $this->until);
    }

    /**
     * @return array<string, int>
     */
    public function ordersByDay(): array
    {
        return $this->fillDays($this->bucket(
            Order::query()
                ->whereBetween('created_at', [$this->from, $this->until])
                ->get(['created_at'])
                ->map(fn (Order $order): string => $order->created_at->timezone('Africa/Algiers')->toDateString())
                ->countBy()
                ->all(),
        ));
    }

    /**
     * @return array<string, string>
     */
    public function revenueByDay(): array
    {
        $totals = [];

        Order::query()
            ->delivered()
            ->whereBetween('delivered_at', [$this->from, $this->until])
            ->get(['delivered_at', 'total'])
            ->each(function (Order $order) use (&$totals): void {
                $day = $order->delivered_at?->timezone('Africa/Algiers')->toDateString();

                if ($day === null) {
                    return;
                }

                $totals[$day] = Money::add($totals[$day] ?? '0.00', (string) $order->total);
            });

        $filled = [];

        foreach (array_keys($this->fillDays([])) as $day) {
            $filled[$day] = $totals[$day] ?? '0.00';
        }

        return $filled;
    }

    /**
     * @return Collection<int, object>
     */
    public function ordersByWilaya(): Collection
    {
        return Order::query()
            ->whereBetween('created_at', [$this->from, $this->until])
            ->selectRaw('wilaya_name, COUNT(*) as aggregate')
            ->groupBy('wilaya_name')
            ->orderByDesc('aggregate')
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function popularProducts(): Collection
    {
        return OrderItem::query()
            ->select('product_name')
            ->selectRaw('SUM(quantity) as units')
            ->whereHas('order', function ($query): void {
                $query->whereBetween('created_at', [$this->from, $this->until])
                    ->where('status', '!=', OrderStatus::Cancelled->value);
            })
            ->groupBy('product_name')
            ->orderByDesc('units')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function popularCategories(): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween('orders.created_at', [$this->from, $this->until])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->whereNull('products.deleted_at')
            ->select('categories.id')
            ->selectRaw('SUM(order_items.quantity) as units')
            ->groupBy('categories.id')
            ->orderByDesc('units')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, Order>
     */
    public function recentOrders(): Collection
    {
        return Order::query()
            ->with('item')
            ->whereBetween('created_at', [$this->from, $this->until])
            ->latest()
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, Customer>
     */
    public function recentCustomers(): Collection
    {
        return Customer::query()
            ->with('wilaya')
            ->latest('updated_at')
            ->limit(5)
            ->get();
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<string, int>
     */
    private function fillDays(array $counts): array
    {
        $filled = [];
        $cursor = $this->from->copy()->timezone('Africa/Algiers')->startOfDay();
        $end = $this->until->copy()->timezone('Africa/Algiers')->startOfDay();
        $guard = 0;

        while ($cursor->lessThanOrEqualTo($end) && $guard < 120) {
            $key = $cursor->toDateString();
            $filled[$key] = (int) ($counts[$key] ?? 0);
            $cursor->addDay();
            $guard++;
        }

        return $filled;
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<string, int>
     */
    private function bucket(array $counts): array
    {
        return $counts;
    }
}
