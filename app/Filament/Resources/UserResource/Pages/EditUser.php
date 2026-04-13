<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getActions(): array
    {
        $actions = [
            Actions\ViewAction::make(),
        ];

        // Only show delete action for non-admin users
        if (!$this->record->has('admin')) {
            $actions[] = Actions\DeleteAction::make()
                ->action(function (User $record) {
                    if ($record->has('admin')) {
                        Notification::make()
                            ->title('Cannot Delete Admin User')
                            ->body('Admin users cannot be deleted for security reasons.')
                            ->danger()
                            ->send();
                        return;
                    }
                    $record->delete();
                });
        }

        return $actions;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Prevent removing admin role from admin users
        if ($this->record->has('admin')) {
            $currentRoles = collect($data['roles'] ?? []);
            if (!$currentRoles->contains('admin')) {
                // Re-add admin role and show notification
                $data['roles'] = $currentRoles->push('admin')->unique()->values()->toArray();
                
                Notification::make()
                    ->title('Admin Role Protected')
                    ->body('The admin role cannot be removed from admin users.')
                    ->warning()
                    ->send();
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        // Show success message
        Notification::make()
            ->title('User Updated')
            ->body('User information has been updated successfully.')
            ->success()
            ->send();
    }
}