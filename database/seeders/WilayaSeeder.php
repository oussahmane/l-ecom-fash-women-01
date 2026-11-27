<?php

namespace Database\Seeders;

use App\Models\Wilaya;
use Illuminate\Database\Seeder;

class WilayaSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{code: string, fr: string, ar: string}> $wilayas */
        $wilayas = require __DIR__.'/data/wilayas.php';

        foreach ($wilayas as $wilaya) {
            $record = Wilaya::query()->firstOrNew(['code' => $wilaya['code']]);

            if ($record->exists) {
                continue;
            }

            $record->fill([
                'name' => ['fr' => $wilaya['fr'], 'ar' => $wilaya['ar']],
                'delivery_fee' => null,
                'is_deliverable' => false,
                'sort_order' => (int) $wilaya['code'],
            ])->save();
        }
    }
}
