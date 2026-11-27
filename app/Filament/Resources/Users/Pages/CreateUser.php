<?php

namespace App\Filament\Resources\Users\Pages;

use App\Activity\ActivityLogger;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected ?string $roleName = null;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->roleName = $data['role'] ?? null;
        unset($data['role']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->getRecord()->syncRoles([$this->roleName]);
        $actor = auth()->user();
        ActivityLogger::record($actor instanceof User ? $actor : null, 'users', 'users.saved', $this->getRecord(), [
            'role' => $this->roleName,
            'is_active' => true,
        ]);
    }
}
