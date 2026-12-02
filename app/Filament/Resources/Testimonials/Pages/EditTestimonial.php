<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Resources\Pages\EditRecord;

/**
 * Page témoignages (Edit).
 */
class EditTestimonial extends EditRecord
{
  protected static string $resource = TestimonialResource::class;

  /**
   * @return array<int, \Filament\Actions\DeleteAction>
   */
  protected function getHeaderActions(): array
  {
    return [
      \Filament\Actions\DeleteAction::make(),
    ];
  }
}
