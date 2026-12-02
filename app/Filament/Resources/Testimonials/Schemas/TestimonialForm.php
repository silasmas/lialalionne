<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Enums\TestimonialSource;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Schéma du formulaire témoignage (site ou réseau social).
 */
class TestimonialForm
{
  /**
   * Configure les champs du formulaire témoignage.
   *
   * @param Schema $schema Schéma Filament
   * @return Schema Schéma configuré
   */
  public static function configure(Schema $schema): Schema
  {
    return $schema
      ->components([
        Section::make('Témoignage')
          ->description('Recopiez un vrai avis de cliente, tel qu\'elle l\'a écrit, avec son accord.')
          ->schema([
            Textarea::make('content')
              ->label('Texte du témoignage')
              ->required()
              ->rows(4)
              ->maxLength(600)
              ->columnSpanFull(),
            TextInput::make('author_name')
              ->label('Nom ou pseudo')
              ->required()
              ->maxLength(120)
              ->helperText('Ex. « Grâce M. » ou « @grace_kin ».'),
            TextInput::make('author_role')
              ->label('Précision')
              ->maxLength(120)
              ->helperText('Ex. « Kinshasa » ou « Cliente depuis 2025 ». Facultatif.'),
          ])
          ->columns(2),
        Section::make('Provenance')
          ->schema([
            Select::make('source')
              ->label('D\'où vient ce témoignage')
              ->options(collect(TestimonialSource::cases())->mapWithKeys(
                fn (TestimonialSource $source): array => [$source->value => $source->label()]
              ))
              ->default(TestimonialSource::Site->value)
              ->selectablePlaceholder(false)
              ->required(),
            TextInput::make('source_url')
              ->label('Lien de la publication')
              ->url()
              ->maxLength(500)
              ->helperText('Lien du commentaire, de la vidéo ou du post (https://…). Affiche « Voir la publication ». Facultatif.'),
            FileUpload::make('avatar_path')
              ->label('Photo de la personne')
              ->image()
              ->disk('public')
              ->directory('testimonials')
              ->maxSize(2048)
              ->helperText('Facultatif. Sans photo, ses initiales s\'affichent.'),
            FileUpload::make('image_path')
              ->label('Capture d\'écran de la publication')
              ->image()
              ->disk('public')
              ->directory('testimonials')
              ->maxSize(5120)
              ->helperText('Facultatif. La capture du commentaire TikTok, Facebook ou WhatsApp.'),
          ])
          ->columns(2),
        Section::make('Affichage')
          ->schema([
            TextInput::make('sort_order')
              ->label('Ordre d\'affichage')
              ->numeric()
              ->default(0)
              ->minValue(0),
            Toggle::make('is_active')
              ->label('Visible sur l\'accueil')
              ->default(true),
          ])
          ->columns(2),
      ]);
  }
}
