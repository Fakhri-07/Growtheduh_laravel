<?php

namespace App\Filament\Resources\Membership\MembershipBenefitResource\Pages;

use App\Filament\Resources\Membership\MembershipBenefitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMembershipBenefits extends ListRecords
{
    protected static string $resource = MembershipBenefitResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
