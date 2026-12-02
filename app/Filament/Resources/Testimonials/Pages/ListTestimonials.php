<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Page témoignages (List).
 */
class ListTestimonials extends ListRecords
{
  protected static string $resource = TestimonialResource::class;

  /**
   * @return array<int, \Filament\Actions\CreateAction>
   */
  protected function getHeaderActions(): array
  {
    return [
      \Filament\Actions\CreateAction::make(),
    ];
  }
}
