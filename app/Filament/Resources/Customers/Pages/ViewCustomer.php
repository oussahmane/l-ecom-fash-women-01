<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.customers.detail')
                ->viewData(fn (): array => [
                    'customer' => $this->getRecord()->load(['wilaya', 'commune', 'orders']),
                ]),
        ]);
    }
}
