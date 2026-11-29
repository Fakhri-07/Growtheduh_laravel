<?php

namespace App\Filament\Resources\SiteSettings\Pages;

use App\Filament\Resources\SiteSettings\SiteSettingResource;
use App\Models\SiteSetting;
use Filament\Resources\Pages\ListRecords;

/** Settings is a single row: the list page goes straight to its edit form. */
class ListSiteSettings extends ListRecords
{
    protected static string $resource = SiteSettingResource::class;

    public function mount(): void
    {
        $settings = SiteSetting::query()->firstOrCreate(['id' => 1]);
        $this->redirect(SiteSettingResource::getUrl('edit', ['record' => $settings]));
    }
}
