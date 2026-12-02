<?php

namespace App\Models;

use App\Enums\TestimonialSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Témoignage client affiché sur l'accueil, saisi dans l'admin (site ou réseau social).
 */
class Testimonial extends Model
{
  /**
   * Attributs assignables en masse.
   *
   * @var list<string>
   */
  protected $fillable = [
    'author_name',
    'author_role',
    'content',
    'source',
    'source_url',
    'avatar_path',
    'image_path',
    'sort_order',
    'is_active',
  ];

  /**
   * Attributs castés automatiquement.
   *
   * @return array<string, string>
   */
  protected function casts(): array
  {
    return [
      'source' => TestimonialSource::class,
      'sort_order' => 'integer',
      'is_active' => 'boolean',
    ];
  }

  /**
   * Restreint la requête aux témoignages publiés, dans l'ordre d'affichage.
   *
   * @param Builder<static> $query Requête Eloquent
   * @return Builder<static> Requête filtrée
   */
  public function scopePublished(Builder $query): Builder
  {
    return $query->where('is_active', true)->orderBy('sort_order')->orderByDesc('id');
  }

  /**
   * Lien vers la publication d'origine, seulement si c'est une adresse web.
   *
   * @return string|null Lien ou null
   */
  public function sourceHref(): ?string
  {
    $url = trim((string) $this->source_url);

    return preg_match('#^https?://#i', $url) === 1 ? $url : null;
  }

  /**
   * Photo de la personne, si elle a été fournie.
   *
   * @return string|null URL publique
   */
  public function avatarUrl(): ?string
  {
    return $this->publicUrl($this->avatar_path);
  }

  /**
   * Capture d'écran de la publication, si elle a été fournie.
   *
   * @return string|null URL publique
   */
  public function imageUrl(): ?string
  {
    return $this->publicUrl($this->image_path);
  }

  /**
   * Initiales affichées quand il n'y a pas de photo.
   *
   * @return string Une ou deux lettres
   */
  public function initials(): string
  {
    $words = preg_split('/\s+/u', trim((string) $this->author_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $letters = array_map(fn (string $word): string => mb_strtoupper(mb_substr(ltrim($word, '@'), 0, 1)), array_slice($words, 0, 2));

    return implode('', $letters) ?: '?';
  }

  /**
   * @param string|null $path Chemin enregistré par l'admin
   * @return string|null URL publique
   */
  private function publicUrl(?string $path): ?string
  {
    $path = trim((string) $path);

    return $path === '' ? null : Storage::disk('public')->url($path);
  }
}
