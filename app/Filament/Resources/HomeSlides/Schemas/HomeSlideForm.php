<?php

namespace App\Filament\Resources\HomeSlides\Schemas;

use App\Enums\SlideMediaType;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Schéma du formulaire slide d'accueil (photo ou vidéo d'animation).
 */
class HomeSlideForm
{
  /**
   * Configure les champs du formulaire slide.
   *
   * @param Schema $schema Schéma Filament
   * @return Schema Schéma configuré
   */
  public static function configure(Schema $schema): Schema
  {
    return $schema
      ->components([
        Section::make('Média')
          ->description('Chaque slide peut être une photo ou une vidéo d\'animation en boucle.')
          ->schema([
            Select::make('media_type')
              ->label('Type de slide')
              ->options(collect(SlideMediaType::cases())->mapWithKeys(
                fn (SlideMediaType $type) => [$type->value => $type->label()]
              )->all())
              ->default(SlideMediaType::Image->value)
              ->required()
              ->native(false)
              ->live(),
            Group::make([
              FileUpload::make('image_path')
                ->label('Photo')
                ->image()
                ->disk('public')
                ->directory('home-slides')
                ->visibility('public')
                ->maxSize(5120)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->required()
                ->helperText('JPG, PNG ou WebP — 5 Mo maximum.'),
            ])
              ->visible(fn (Get $get): bool => self::isImageType($get('media_type'))),
            Group::make([
              FileUpload::make('video_path')
                ->label('Vidéo d\'animation')
                ->disk('public')
                ->directory('home-slides')
                ->visibility('public')
                ->maxSize(30720)
                ->acceptedFileTypes([
                  'video/mp4',
                  'video/webm',
                  'video/quicktime',
                  'video/x-m4v',
                ])
                ->required()
                ->helperText('MP4 ou WebM recommandé, 30 Mo max. Lecture automatique, muette et en boucle sur l\'accueil.'),
              FileUpload::make('poster_path')
                ->label('Image d\'attente (poster)')
                ->image()
                ->disk('public')
                ->directory('home-slides')
                ->visibility('public')
                ->maxSize(5120)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->helperText('Affichée avant le démarrage de la vidéo, ou si la lecture auto est bloquée.'),
            ])
              ->visible(fn (Get $get): bool => self::isVideoType($get('media_type'))),
          ]),
        Section::make('Texte & bouton')
          ->schema([
            TextInput::make('kicker')
              ->label('Sur-titre')
              ->maxLength(120)
              ->helperText('Petite ligne au-dessus du titre (ex. « Cure détox 100% naturelle »).'),
            TextInput::make('title')
              ->label('Titre')
              ->required()
              ->maxLength(160),
            TextInput::make('button_label')
              ->label('Libellé du bouton')
              ->maxLength(80)
              ->helperText('Laisser vide pour masquer le bouton.'),
            Select::make('button_target')
              ->label('Page de destination du bouton')
              ->options(fn (): array => self::linkOptions())
              ->searchable()
              ->placeholder('Choisir une page, une catégorie ou un produit…')
              ->live()
              ->dehydrated(false)
              ->afterStateHydrated(function (Select $component, Get $get): void {
                $url = (string) $get('button_url');
                $component->state(self::knowsLink($url) ? $url : null);
              })
              ->afterStateUpdated(function (?string $state, Set $set): void {
                if (filled($state)) {
                  $set('button_url', $state);
                }
              })
              ->helperText('Le lien ci-contre se remplit tout seul.'),
            TextInput::make('button_url')
              ->label('Lien du bouton')
              ->maxLength(255)
              ->helperText('Rempli par la liste. Pour un autre lien (WhatsApp, site externe), saisissez-le ici : https://…'),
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

  /**
   * Indique si le type de média sélectionné est une photo.
   *
   * @param mixed $mediaType Valeur brute du formulaire
   * @return bool True si photo
   */
  private static function isImageType(mixed $mediaType): bool
  {
    return self::mediaTypeValue($mediaType) === SlideMediaType::Image->value;
  }

  /**
   * Indique si le type de média sélectionné est une vidéo.
   *
   * @param mixed $mediaType Valeur brute du formulaire
   * @return bool True si vidéo
   */
  private static function isVideoType(mixed $mediaType): bool
  {
    return self::mediaTypeValue($mediaType) === SlideMediaType::Video->value;
  }

  /**
   * Normalise la valeur du type de média (enum ou chaîne).
   *
   * @param mixed $mediaType Valeur brute du formulaire
   * @return string Valeur enum
   */
  private static function mediaTypeValue(mixed $mediaType): string
  {
    if ($mediaType instanceof SlideMediaType) {
      return $mediaType->value;
    }

    return (string) $mediaType;
  }

  /**
   * Pages vers lesquelles un bouton de slide peut mener, par groupe (lien => libellé).
   *
   * @return array<string, array<string, string>> Options groupées
   */
  public static function linkOptions(): array
  {
    $options = [
      'Pages du site' => [
        '/boutique' => 'Boutique (tous les produits)',
        '/boutique?selection=nouveautes' => 'Boutique — Nouveautés',
        '/boutique?selection=offres' => 'Boutique — Offres spéciales',
        '/a-propos' => 'À propos',
        '/panier' => 'Panier',
        '/connexion' => 'Connexion',
        '/inscription' => 'Créer un compte',
        '/mon-compte' => 'Mon compte',
        '/' => 'Accueil',
      ],
    ];

    try {
      $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
      $products = Product::query()->where('is_active', true)->orderBy('name')->get(['name', 'slug']);
    } catch (\Throwable) {
      return $options;
    }

    if ($categories->isNotEmpty()) {
      $options['Catégories'] = $categories->mapWithKeys(fn (Category $c): array => ['/boutique?categorie='.$c->id => 'Catégorie — '.$c->name])->all();
    }

    try {
      $whatsapp = app(\App\Services\SiteSettingsService::class)->whatsappUrl();
    } catch (\Throwable) {
      $whatsapp = null;
    }

    if (filled($whatsapp)) {
      $options['Pages du site'][$whatsapp] = 'WhatsApp — écrire à la conseillère';
    }

    if ($products->isNotEmpty()) {
      $options['Produits'] = $products->mapWithKeys(fn (Product $p): array => ['/produits/'.$p->slug => 'Produit — '.$p->name])->all();
    }

    return $options;
  }

  /**
   * Indique si un lien fait partie de la liste proposée.
   *
   * @param string $url Lien enregistré
   * @return bool Vrai si la liste le contient
   */
  private static function knowsLink(string $url): bool
  {
    foreach (self::linkOptions() as $group) {
      if (array_key_exists($url, $group)) {
        return true;
      }
    }

    return false;
  }
}
