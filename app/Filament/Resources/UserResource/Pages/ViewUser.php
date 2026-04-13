<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getActions(): array
    {
        $actions = [
            Actions\EditAction::make(),
        ];

        // Only show delete action for non-admin users
        if (!$this->record->has('admin')) {
            $actions[] = Actions\DeleteAction::make();
        }

        return $actions;
    }
}