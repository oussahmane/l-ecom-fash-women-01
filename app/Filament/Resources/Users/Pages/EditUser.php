<?php

namespace App\Filament\Resources\Users\Pages;

use App\Activity\ActivityLogger;
use App\Enums\StaffRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected ?string $roleName = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $record */
        $record = $this->getRecord();

        $data['role'] = $record->roleName();
        unset($data['password']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->roleName = $data['role'] ?? null;
        unset($data['role']);

        /** @var User $record */
        $record = $this->getRecord();
        $actor = auth()->user();

        if ($actor instanceof User && $actor->is($record) && array_key_exists('is_active', $data) && ! $data['is_active']) {
            throw ValidationException::withMessages([
                'data.is_active' => __('admin.users.cannot_disable_self'),
            ]);
        }

        if (
            $record->hasRole(StaffRole::Owner->value)
            && $this->roleName !== StaffRole::Owner->value
            && User::role(StaffRole::Owner->value)->count() <= 1
        ) {
            throw ValidationException::withMessages([
                'data.role' => __('admin.users.last_owner'),
            ]);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->roleName !== null) {
            $this->getRecord()->syncRoles([$this->roleName]);
        }

        $actor = auth()->user();
        ActivityLogger::record($actor instanceof User ? $actor : null, 'users', 'users.saved', $this->getRecord(), [
            'role' => $this->roleName,
            'is_active' => (bool) $this->getRecord()->is_active,
        ]);
    }
}
