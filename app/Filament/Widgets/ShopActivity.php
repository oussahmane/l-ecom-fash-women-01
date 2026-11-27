<?php

namespace App\Filament\Widgets;

use App\Dashboard\BusinessReport;
use App\Models\Category;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class ShopActivity extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.shop-activity';

    protected int|string|array $columnSpan = 'full';

    public function report(): BusinessReport
    {
        return BusinessReport::fromFilters($this->pageFilters);
    }

    /**
     * @return array<int, string>
     */
    public function categoryNames(): array
    {
        $rows = $this->report()->popularCategories();
        $categories = Category::query()->whereIn('id', $rows->pluck('id'))->get()->keyBy('id');
        $names = [];

        foreach ($rows as $row) {
            $category = $categories->get($row->id);
            $names[$row->id] = $category?->getTranslation('name', app()->getLocale()) ?: '—';
        }

        return $names;
    }
}
