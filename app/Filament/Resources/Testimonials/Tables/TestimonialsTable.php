<?php

namespace App\Filament\Resources\Testimonials\Tables;

use App\Enums\TestimonialSource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Configuration de la table listing des témoignages.
 */
class TestimonialsTable
{
  /**
   * @param Table $table Table Filament
   * @return Table Table configurée
   */
  public static function configure(Table $table): Table
  {
    return $table
      ->defaultSort('sort_order')
      ->reorderable('sort_order')
      ->columns([
        TextColumn::make('author_name')
          ->label('Nom')
          ->searchable()
          ->sortable(),
        TextColumn::make('content')
          ->label('Témoignage')
          ->limit(70)
          ->searchable(),
        TextColumn::make('source')
          ->label('Provenance')
          ->badge()
          ->formatStateUsing(fn (TestimonialSource $state): string => $state->label()),
        TextColumn::make('sort_order')
          ->label('Ordre')
          ->numeric()
          ->sortable(),
        IconColumn::make('is_active')
          ->label('Visible')
          ->boolean(),
      ])
      ->recordActions([
        EditAction::make(),
      ])
      ->toolbarActions([
        BulkActionGroup::make([
          DeleteBulkAction::make(),
        ]),
      ]);
  }
}
