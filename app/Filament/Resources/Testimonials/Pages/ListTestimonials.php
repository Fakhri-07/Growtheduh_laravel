<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Resources\Pages\ListRecords;

/** No "create" button: reviews only come from real visitors. */
class ListTestimonials extends ListRecords
{
    protected static string $resource = TestimonialResource::class;
}
