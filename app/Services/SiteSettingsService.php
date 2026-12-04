<?php

namespace App\Services;

use App\Enums\AuthMode;
use App\Enums\PaymentMethod;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * Service de lecture/écriture des paramètres boutique (auth, paiements).
 */
class SiteSettingsService
{
  private const CACHE_KEY = 'site_settings.all';

  /**
   * Valeurs par défaut si absentes en base.
   *
   * @var array<string, mixed>
   */
  private const DEFAULTS = [
    'auth_mode' => AuthMode::EmailOtp->value,
    'payment_card_enabled' => true,
    'payment_mobile_money_enabled' => true,
    'currency_mode' => 'dual',
    'currency_primary' => 'CDF',
    'currency_secondary' => 'USD',
    'rate_eur_cdf' => 2850,
    'rate_eur_usd' => 1.08,
    'pickup_in_store_enabled' => true,
    'pickup_store_name' => 'Boutique Lialalionne',
    'pickup_store_address' => 'Kinshasa, RDC — retrait sur place du lundi au samedi.',
    'payment_in_store_enabled' => true,
    'whatsapp_number' => null,
    'whatsapp_team_number' => null,
    'whatsapp_button_enabled' => true,
    'coming_soon_enabled' => false,
    'coming_soon_title' => 'Lialalionne arrive bientôt',
    'coming_soon_message' => 'Notre boutique en ligne de soins corporels premium ouvre très prochainement. La puissance d\'une lionne, la peau d\'une reine.',
    'coming_soon_launch_at' => null,
    'coming_soon_bypass_secret' => null,
    'home_slider_template' => 'classic',
    'social_facebook_url' => null,
    'social_instagram_url' => null,
    'social_tiktok_url' => null,
    'social_youtube_url' => null,
    'social_x_url' => null,
    'anthropic_api_key' => null,
    'bot_ai_model' => null,
  ];

  /**
   * Modèles de bannière de la page d'accueil proposés dans l'admin.
   *
   * @var array<string, string>
   */
  public const HOME_SLIDER_TEMPLATES = [
    'classic' => 'Classique (fondu entre les bannières)',
    'cinema' => 'Cinéma (les bannières se poussent en continu, pleine largeur)',
  ];

  /**
   * Modèles Claude proposés dans l'admin.
   *
   * @var array<string, string>
   */
  public const AI_MODELS = [
    'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5 (rapide, le moins cher)',
    'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (plus fin, environ 2× plus cher)',
  ];

  /**
   * Retourne tous les paramètres fusionnés avec les défauts.
   *
   * @return array<string, mixed> Paramètres applicatifs
   */
  public function all(): array
  {
    try {
      if (!Schema::hasTable('settings')) {
        return self::DEFAULTS;
      }
    } catch (\Throwable) {
      return self::DEFAULTS;
    }

    return Cache::remember(self::CACHE_KEY, 3600, function (): array {
      $stored = Setting::query()
        ->get()
        ->mapWithKeys(function (Setting $setting): array {
          $value = $setting->value;

          if (is_array($value) && array_key_exists('value', $value)) {
            return [$setting->key => $value['value']];
          }

          return [$setting->key => $value];
        })
        ->toArray();

      return array_merge(self::DEFAULTS, $stored);
    });
  }

  /**
   * Lit une clé de paramètre.
   *
   * @param string $key Clé du paramètre
   * @param mixed $default Valeur par défaut
   * @return mixed Valeur du paramètre
   */
  public function get(string $key, mixed $default = null): mixed
  {
    $all = $this->all();

    return $all[$key] ?? $default;
  }

  /**
   * Enregistre plusieurs paramètres et vide le cache.
   *
   * @param array<string, mixed> $values Paramètres à persister
   * @return void
   */
  public function setMany(array $values): void
  {
    foreach ($values as $key => $value) {
      Setting::query()->updateOrCreate(
        ['key' => $key],
        ['value' => ['value' => $value]]
      );
    }

    Cache::forget(self::CACHE_KEY);
  }

  /**
   * Clé de l'API Claude : celle saisie dans l'admin (chiffrée en base), sinon celle du .env.
   *
   * @return string|null Clé en clair, ou null si aucune
   */
  public function anthropicKey(): ?string
  {
    $stored = $this->get('anthropic_api_key');

    if (is_string($stored) && $stored !== '') {
      try {
        return Crypt::decryptString($stored);
      } catch (\Throwable) {
        // Clé illisible (APP_KEY changée) : on retombe sur le .env.
      }
    }

    $env = config('services.anthropic.key');

    return filled($env) ? (string) $env : null;
  }

  /**
   * Enregistre une nouvelle clé Claude, chiffrée.
   *
   * @param string|null $key Clé en clair ; null efface la clé de l'admin (retour au .env)
   * @return void
   */
  public function setAnthropicKey(?string $key): void
  {
    $this->setMany(['anthropic_api_key' => filled($key) ? Crypt::encryptString(trim((string) $key)) : null]);
  }

  /**
   * Quatre derniers caractères de la clé active, pour la reconnaître sans l'afficher.
   *
   * @return string|null Fin de clé
   */
  public function anthropicKeyHint(): ?string
  {
    $key = $this->anthropicKey();

    return $key ? '…' . mb_substr($key, -4) : null;
  }

  /**
   * Indique d'où vient la clé active : admin, .env ou aucune.
   *
   * @return string admin|env|none
   */
  public function anthropicKeySource(): string
  {
    $stored = $this->get('anthropic_api_key');

    if (is_string($stored) && $stored !== '') {
      return 'admin';
    }

    return filled(config('services.anthropic.key')) ? 'env' : 'none';
  }

  /**
   * Modèle Claude : celui choisi dans l'admin, sinon BOT_AI_MODEL.
   *
   * @return string Identifiant du modèle
   */
  public function aiModel(): string
  {
    $model = $this->get('bot_ai_model');

    return is_string($model) && $model !== '' ? $model : (string) config('bot.ai.model');
  }

  /**
   * Retourne le mode d'authentification client actif.
   *
   * @return AuthMode Mode configuré
   */
  public function authMode(): AuthMode
  {
    $value = $this->get('auth_mode', AuthMode::EmailOtp->value);

    return AuthMode::tryFrom((string) $value) ?? AuthMode::EmailOtp;
  }

  /**
   * Indique si une méthode de paiement est activée côté admin.
   *
   * @param PaymentMethod $method Méthode de paiement
   * @return bool True si activée
   */
  public function isPaymentMethodEnabled(PaymentMethod $method): bool
  {
    return match ($method) {
      PaymentMethod::Stripe => (bool) $this->get('payment_card_enabled', true),
      PaymentMethod::MobileMoney => (bool) $this->get('payment_mobile_money_enabled', true),
      PaymentMethod::Cod => (bool) $this->get('payment_cod_enabled', false),
      default => false,
    };
  }

  /**
   * Retourne les méthodes de paiement activées pour le checkout.
   *
   * @return list<PaymentMethod> Méthodes disponibles
   */
  public function enabledPaymentMethods(): array
  {
    $methods = [];

    if ($this->isPaymentMethodEnabled(PaymentMethod::Stripe)) {
      $methods[] = PaymentMethod::Stripe;
    }

    if ($this->isPaymentMethodEnabled(PaymentMethod::MobileMoney)) {
      $methods[] = PaymentMethod::MobileMoney;
    }

    if ($this->isPaymentMethodEnabled(PaymentMethod::Cod)) {
      $methods[] = PaymentMethod::Cod;
    }

    return $methods;
  }

  /**
   * Mode devises : une seule ou deux monnaies au checkout.
   *
   * @return string single ou dual
   */
  public function currencyMode(): string
  {
    $mode = (string) $this->get('currency_mode', 'dual');

    return in_array($mode, ['single', 'dual'], true) ? $mode : 'dual';
  }

  /**
   * Devise principale configurée (CDF ou USD).
   *
   * @return string Code devise
   */
  public function primaryCurrency(): string
  {
    $currency = strtoupper((string) $this->get('currency_primary', 'CDF'));

    return in_array($currency, ['CDF', 'USD'], true) ? $currency : 'CDF';
  }

  /**
   * Devise secondaire si mode dual.
   *
   * @return string Code devise
   */
  public function secondaryCurrency(): string
  {
    $currency = strtoupper((string) $this->get('currency_secondary', 'USD'));

    return in_array($currency, ['CDF', 'USD'], true) ? $currency : 'USD';
  }

  /**
   * Indique si le retrait en boutique est proposé au checkout.
   *
   * @return bool True si activé
   */
  public function isPickupEnabled(): bool
  {
    return (bool) $this->get('pickup_in_store_enabled', true);
  }

  /**
   * Indique si la cliente peut commander puis payer sur place au retrait
   * (commande mise de côté). Nécessite le retrait en boutique.
   *
   * @return bool True si activé
   */
  public function isInStorePaymentEnabled(): bool
  {
    return $this->isPickupEnabled() && (bool) $this->get('payment_in_store_enabled', true);
  }

  /**
   * Numéro WhatsApp de l'agent qui met les commandes de côté (243…).
   *
   * @return string|null Numéro normalisé
   */
  public function teamWhatsappNumber(): ?string
  {
    return $this->normalizeWhatsapp((string) $this->get('whatsapp_team_number', ''));
  }

  /**
   * Numéro WhatsApp de la boutique au format international sans « + »
   * (ex. 243812345678), ou null s'il n'est pas renseigné.
   *
   * @return string|null Numéro normalisé
   */
  public function whatsappNumber(): ?string
  {
    return $this->normalizeWhatsapp((string) $this->get('whatsapp_number', ''));
  }

  /**
   * @param string $raw Numéro saisi
   * @return string|null Numéro 243… ou null
   */
  private function normalizeWhatsapp(string $raw): ?string
  {
    $digits = preg_replace('/\D+/', '', $raw) ?? '';

    if ($digits === '') {
      return null;
    }

    if (str_starts_with($digits, '0')) {
      $digits = '243' . substr($digits, 1);
    }

    return strlen($digits) >= 11 ? $digits : null;
  }

  /**
   * Lien wa.me vers la conversation avec la boutique, message pré-rempli.
   *
   * @param string|null $text Message proposé à la cliente
   * @return string|null URL, ou null sans numéro
   */
  public function whatsappUrl(?string $text = null): ?string
  {
    $number = $this->whatsappNumber();

    if (!$number) {
      return null;
    }

    return 'https://wa.me/' . $number . ($text ? '?text=' . rawurlencode($text) : '');
  }

  /**
   * Indique si le bouton WhatsApp flottant est affiché sur le site.
   *
   * @return bool True si un numéro est renseigné et le bouton activé
   */
  public function isWhatsappButtonEnabled(): bool
  {
    return $this->whatsappNumber() !== null && (bool) $this->get('whatsapp_button_enabled', true);
  }

  /**
   * Indique si le mode Coming Soon est activé.
   *
   * @return bool True si la boutique publique est fermée
   */
  public function isComingSoonEnabled(): bool
  {
    return (bool) $this->get('coming_soon_enabled', false);
  }

  /**
   * Retourne le titre affiché sur la page Coming Soon.
   *
   * @return string Titre
   */
  public function comingSoonTitle(): string
  {
    return (string) $this->get('coming_soon_title', 'Lialalionne arrive bientôt');
  }

  /**
   * Retourne le message affiché sur la page Coming Soon.
   *
   * @return string Message
   */
  public function comingSoonMessage(): string
  {
    return (string) $this->get('coming_soon_message', '');
  }

  /**
   * Retourne la date de lancement affichée si renseignée.
   *
   * @return string|null Date ISO ou null
   */
  public function comingSoonLaunchAt(): ?string
  {
    $value = $this->get('coming_soon_launch_at');

    return $value ? (string) $value : null;
  }

  /**
   * Retourne le secret permettant un accès manuel à la boutique.
   *
   * @return string|null Secret ou null
   */
  public function comingSoonBypassSecret(): ?string
  {
    $secret = $this->get('coming_soon_bypass_secret');

    return $secret ? (string) $secret : null;
  }

  /**
   * Réseaux sociaux proposés dans l'admin (clé de réglage => nom, icône).
   *
   * @var array<string, array{label: string, brand: string}>
   */
  public const SOCIAL_NETWORKS = [
    'social_facebook_url' => ['label' => 'Facebook', 'brand' => 'facebook'],
    'social_instagram_url' => ['label' => 'Instagram', 'brand' => 'instagram'],
    'social_tiktok_url' => ['label' => 'TikTok', 'brand' => 'tiktok'],
    'social_youtube_url' => ['label' => 'YouTube', 'brand' => 'youtube'],
    'social_x_url' => ['label' => 'X (Twitter)', 'brand' => 'x'],
  ];

  /**
   * Liens des réseaux sociaux renseignés dans l'admin (les champs vides ne sont pas affichés).
   *
   * @return list<array{label: string, brand: string, url: string}> Liens à afficher
   */
  public function socialLinks(): array
  {
    $links = [];

    foreach (self::SOCIAL_NETWORKS as $key => $network) {
      $url = trim((string) $this->get($key));

      if (preg_match('#^https?://#i', $url) === 1) {
        $links[] = $network + ['url' => $url];
      }
    }

    return $links;
  }

  /**
   * Modèle de bannière de la page d'accueil : classic (par défaut) ou cinema.
   *
   * @return string Clé du modèle
   */
  public function homeSliderTemplate(): string
  {
    $template = (string) $this->get('home_slider_template', 'classic');

    return array_key_exists($template, self::HOME_SLIDER_TEMPLATES) ? $template : 'classic';
  }

  /**
   * Code marchand FlexPay : celui saisi dans l'admin (base), sinon FLEXPAY_MARCHAND du .env.
   *
   * @return string|null Code marchand
   */
  public function flexPayMerchant(): ?string
  {
    return $this->flexPayValue('flexpay_merchant', 'services.flexpay.merchant');
  }

  /**
   * Jeton de l'API FlexPay : celui de la base (en clair ou chiffré), sinon FLEXPAY_API_TOKEN du .env.
   *
   * @return string|null Jeton
   */
  public function flexPayApiToken(): ?string
  {
    $stored = $this->get('flexpay_api_token');

    if (is_string($stored) && trim($stored) !== '') {
      try {
        return self::cleanToken(Crypt::decryptString($stored));
      } catch (\Throwable) {
        return self::cleanToken($stored);
      }
    }

    return self::cleanToken(config('services.flexpay.token'));
  }

  /**
   * Jeton tel que FlexPay le donne, souvent copié avec « Bearer », des guillemets ou un retour
   * à la ligne : on garde seulement le jeton (sinon « The Token's Signature resulted invalid »).
   *
   * @param mixed $token Jeton saisi
   * @return string|null Jeton nettoyé
   */
  public static function cleanToken(mixed $token): ?string
  {
    $token = trim((string) $token, " \t\n\r\0\x0B\"'");
    $token = (string) preg_replace('/^bearer\s+/i', '', $token);
    $token = (string) preg_replace('/\s+/', '', $token);

    return $token === '' ? null : $token;
  }

  /**
   * Adresse FlexPay des demandes Mobile Money.
   *
   * @return string Adresse
   */
  public function flexPayGatewayMobile(): string
  {
    return (string) $this->flexPayValue('flexpay_gateway_mobile', 'services.flexpay.gateway_mobile');
  }

  /**
   * Adresse FlexPay du paiement par carte.
   *
   * @return string Adresse
   */
  public function flexPayGatewayCard(): string
  {
    return (string) $this->flexPayValue('flexpay_gateway_card', 'services.flexpay.gateway_card');
  }

  /**
   * Adresse FlexPay de vérification d'un paiement.
   *
   * @return string Adresse
   */
  public function flexPayGatewayCheck(): string
  {
    return (string) $this->flexPayValue('flexpay_gateway_check', 'services.flexpay.gateway_check');
  }

  /**
   * Code du shop FlexPay (sous-compte du marchand) : celui de l'Installation (base), sinon
   * FLEXPAY_SHOP_CODE du .env. Vide : paiement sans shop.
   *
   * @return string|null Code shop
   */
  public function flexPayShopCode(): ?string
  {
    return $this->flexPayValue('flexpay_shop_code', 'services.flexpay.shop_code');
  }

  /**
   * FlexPay est prêt quand le marchand et le jeton sont renseignés (base ou .env).
   *
   * @return bool Vrai si prêt
   */
  public function isFlexPayConfigured(): bool
  {
    return filled($this->flexPayMerchant()) && filled($this->flexPayApiToken());
  }

  /**
   * Réglage FlexPay : la valeur de la base si elle est remplie, sinon celle de la configuration.
   *
   * @param string $key Clé en base
   * @param string $config Clé de configuration
   * @return string|null Valeur
   */
  private function flexPayValue(string $key, string $config): ?string
  {
    $stored = $this->get($key);

    if (is_string($stored) && trim($stored) !== '') {
      return trim($stored);
    }

    $fallback = config($config);

    return filled($fallback) ? (string) $fallback : null;
  }
}
