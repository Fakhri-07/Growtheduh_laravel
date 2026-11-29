<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Pages\Concerns\SavesPrivilegedUserFields;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    use SavesPrivilegedUserFields;

    protected static string $resource = UserResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->fillUser($record, $data);
    }

    protected function afterSave(): void
    {
        $this->syncDoctorVerification();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->hidden(fn () => UserResource::isSelf($this->record)),
        ];
    }
}
