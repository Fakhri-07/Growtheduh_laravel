<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Article;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $pending = Testimonial::query()->where('status', 'pending')->count();

        return [
            Stat::make('Artikel terbit', Article::query()->live()->count())
                ->description(Article::query()->where('status', 'draft')->count().' draf'),
            Stat::make('Layanan', Service::query()->count()),
            Stat::make('Anggota tim', TeamMember::query()->count()),
            Stat::make('Total ulasan masuk', Testimonial::query()->count()),
            Stat::make('Ulasan menunggu', $pending)
                ->description($pending ? 'Perlu ditinjau' : 'Semua sudah ditinjau')
                ->color($pending ? 'warning' : 'success')
                ->url(TestimonialResource::getUrl('index')),
        ];
    }
}
