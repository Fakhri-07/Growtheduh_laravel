<?php

namespace App\Filament\Resources\Finance\RevenueSharingRuleResource\Pages;

use App\Filament\Resources\Finance\RevenueSharingRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRevenueSharingRules extends ListRecords
{
    protected static string $resource = RevenueSharingRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
