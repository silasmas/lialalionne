<?php

namespace App\Enums;

/**
 * Provenance d'un témoignage client (site ou réseau social).
 */
enum TestimonialSource: string
{
  case Site = 'site';
  case TikTok = 'tiktok';
  case Facebook = 'facebook';
  case Instagram = 'instagram';
  case WhatsApp = 'whatsapp';

  /**
   * Nom affichable de la provenance.
   *
   * @return string Libellé
   */
  public function label(): string
  {
    return match ($this) {
      self::Site => 'Site',
      self::TikTok => 'TikTok',
      self::Facebook => 'Facebook',
      self::Instagram => 'Instagram',
      self::WhatsApp => 'WhatsApp',
    };
  }

  /**
   * Mention affichée sur la carte du témoignage.
   *
   * @return string Mention
   */
  public function badge(): string
  {
    return $this === self::Site ? 'Avis client' : 'Vu sur '.$this->label();
  }

  /**
   * Couleur de la pastille de provenance.
   *
   * @return string Couleur CSS
   */
  public function color(): string
  {
    return match ($this) {
      self::Site => '#C5A059',
      self::TikTok => '#111111',
      self::Facebook => '#1877F2',
      self::Instagram => '#C13584',
      self::WhatsApp => '#25D366',
    };
  }
}
