<?php

namespace App\Filament\Pages;

use App\Enums\AuthMode;
use App\Services\SiteSettingsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Http;

/**
 * Page admin de configuration boutique (auth client et paiements).
 */
class ShopSettings extends Page
{
  protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

  protected static string | \UnitEnum | null $navigationGroup = 'Paramètres';

  protected static ?int $navigationSort = 0;

  protected static ?string $navigationLabel = 'Boutique';

  protected static ?string $title = 'Paramètres boutique';

  /**
   * @var array<string, mixed>|null
   */
  public ?array $data = [];

  /**
   * Charge les paramètres actuels dans le formulaire.
   *
   * @param SiteSettingsService $settings Service paramètres
   * @return void
   */
  public function mount(SiteSettingsService $settings): void
  {
    // La clé de l'IA n'est jamais renvoyée au navigateur : le champ reste vide.
    // Le jeton FlexPay non plus : on affiche seulement s'il est renseigné.
    $this->form->fill(array_replace($settings->all(), ['anthropic_api_key' => null, 'flexpay_api_token' => null]));
  }

  /**
   * Schéma par défaut du formulaire de paramètres.
   *
   * @param Schema $schema Schéma Filament
   * @return Schema Schéma configuré
   */
  public function defaultForm(Schema $schema): Schema
  {
    return $schema
      ->statePath('data');
  }

  /**
   * Champs de configuration boutique.
   *
   * @param Schema $schema Schéma Filament
   * @return Schema Schéma configuré
   */
  public function form(Schema $schema): Schema
  {
    return $schema->components([
      Section::make('Page d\'accueil')
        ->description('Le modèle « Cinéma » reprend les bannières de Bannières du site, sans rien y changer. On revient au modèle classique à tout moment.')
        ->schema([
          Select::make('home_slider_template')
            ->label('Modèle de bannière')
            ->options(SiteSettingsService::HOME_SLIDER_TEMPLATES)
            ->default('classic')
            ->selectablePlaceholder(false)
            ->required(),
        ]),
      Section::make('Réseaux sociaux')
        ->description('Les icônes du pied de page. Un champ laissé vide n\'affiche pas l\'icône.')
        ->schema(collect(SiteSettingsService::SOCIAL_NETWORKS)->map(
          fn (array $network, string $key): TextInput => TextInput::make($key)
            ->label($network['label'])
            ->url()
            ->maxLength(255)
            ->placeholder('https://…')
        )->values()->all())
        ->columns(2),
      Section::make('Authentification client')
        ->description('Mode de connexion et d\'inscription sur la boutique.')
        ->schema([
          Select::make('auth_mode')
            ->label('Mode d\'authentification')
            ->options(collect(AuthMode::cases())->mapWithKeys(
              fn (AuthMode $mode) => [$mode->value => $mode->label()]
            )->all())
            ->required()
            ->native(false),
        ]),
      Section::make('Paiements')
        ->description('FlexPay : Mobile Money + carte (initiate + callback webhook).')
        ->schema([
          Toggle::make('payment_card_enabled')
            ->label('Carte bancaire')
            ->default(true),
          Toggle::make('payment_mobile_money_enabled')
            ->label('Mobile Money')
            ->default(true),
          TextInput::make('flexpay_merchant')
            ->label('Code marchand FlexPay')
            ->placeholder(fn () => (string) config('services.flexpay.merchant') ?: 'SDEVELOPPE')
            ->helperText('Sensible à la casse. Vide : celui du serveur (.env).')
            ->maxLength(120),
          TextInput::make('flexpay_shop_code')
            ->label('Code shop FlexPay')
            ->helperText('Shop ouvert par FlexPay sous le compte marchand : l’argent arrive sur ce shop. Vide : paiement sans shop.')
            ->maxLength(120),
          TextInput::make('flexpay_api_token')
            ->label('Jeton FlexPay')
            ->password()
            ->revealable(false)
            ->autocomplete('off')
            ->placeholder(fn (SiteSettingsService $settings) => filled($settings->get('flexpay_api_token'))
              ? 'Enregistré — laisser vide pour le conserver'
              : (filled(config('services.flexpay.token')) ? 'Celui du serveur (.env) — laisser vide pour le garder' : 'Non renseigné'))
            ->helperText('Chiffré, jamais réaffiché. En beta : le jeton beta de FlexPay.'),
          TextInput::make('flexpay_gateway_mobile')
            ->label('Adresse Mobile Money')
            ->placeholder(fn () => (string) config('services.flexpay.gateway_mobile'))
            ->helperText('Shop en beta : https://beta-corporateapi.flexpaie.com/api/rest/v2/paymentService. Vide : celle du serveur.')
            ->url()
            ->maxLength(255),
          TextInput::make('flexpay_gateway_card')
            ->label('Adresse carte bancaire')
            ->placeholder(fn () => (string) config('services.flexpay.gateway_card'))
            ->helperText('Shop : la même adresse paymentService (type 2). Vide : celle du serveur.')
            ->url()
            ->maxLength(255),
          TextInput::make('flexpay_gateway_check')
            ->label('Adresse de vérification')
            ->placeholder(fn () => (string) config('services.flexpay.gateway_check'))
            ->helperText('Shop en beta : https://beta-corporateapi.flexpaie.com/api/rest/v1/check. Vide : celle du serveur.')
            ->url()
            ->maxLength(255),
          Toggle::make('payment_cod_enabled')
            ->label('Paiement à la livraison')
            ->helperText('Aucun encaissement en ligne : le client paie en espèces à réception. Le paiement est confirmé manuellement par l\'admin.')
            ->default(false),
        ]),
      Section::make('Devises')
        ->description('Prix catalogue en EUR, conversion CDF / USD au checkout.')
        ->schema([
          Select::make('currency_mode')
            ->label('Mode devises')
            ->options([
              'single' => 'Une seule monnaie',
              'dual' => 'Deux monnaies (client choisit)',
            ])
            ->required()
            ->native(false),
          Select::make('currency_primary')
            ->label('Devise principale')
            ->options(['CDF' => 'Franc congolais (CDF)', 'USD' => 'Dollar (USD)'])
            ->required(),
          Select::make('currency_secondary')
            ->label('Devise secondaire (mode dual)')
            ->options(['CDF' => 'Franc congolais (CDF)', 'USD' => 'Dollar (USD)'])
            ->required(),
          TextInput::make('rate_eur_cdf')
            ->label('Taux EUR → CDF')
            ->numeric()
            ->required(),
          TextInput::make('rate_eur_usd')
            ->label('Taux EUR → USD')
            ->numeric()
            ->required(),
        ])
        ->columns(2),
      Section::make('Retrait boutique')
        ->schema([
          Toggle::make('pickup_in_store_enabled')
            ->label('Proposer le retrait en boutique (sans frais de livraison)')
            ->default(true),
          TextInput::make('pickup_store_name')
            ->label('Nom du point de retrait')
            ->maxLength(255),
          Textarea::make('pickup_store_address')
            ->label('Adresse / horaires')
            ->rows(3),
          Toggle::make('payment_in_store_enabled')
            ->label('Commander sur WhatsApp et payer en boutique au retrait')
            ->helperText('La commande est réservée (stock déduit), l\'agent est prévenu sur WhatsApp pour la mettre de côté, et la cliente paie sur place.')
            ->default(true),
        ]),
      Section::make('WhatsApp (conseillère Chez Lia)')
        ->description('Numéro de la ligne WhatsApp Cloud de la boutique. Il alimente le bouton flottant et « Commander sur WhatsApp » sur les fiches produits.')
        ->schema([
          TextInput::make('whatsapp_number')
            ->label('Numéro WhatsApp de la boutique')
            ->placeholder('+243 81 234 5678')
            ->tel()
            ->maxLength(20),
          TextInput::make('whatsapp_team_number')
            ->label('WhatsApp de l\'agent qui prépare les commandes')
            ->helperText('Reçoit un message à chaque commande « payer en boutique » pour mettre les produits de côté.')
            ->placeholder('+243 81 234 5678')
            ->tel()
            ->maxLength(20),
          Toggle::make('whatsapp_button_enabled')
            ->label('Afficher le bouton WhatsApp flottant sur le site')
            ->default(true),
        ]),
      Section::make('Intelligence artificielle (conseillère Chez Lia)')
        ->description('Clé de l\'API Claude (console.anthropic.com → API Keys). Sans clé valide, chaque message WhatsApp est transféré à l\'équipe et le bot se tait.')
        ->schema([
          TextInput::make('anthropic_api_key')
            ->label('Clé API Claude')
            ->password()
            ->revealable(false)
            ->autocomplete('off')
            ->maxLength(300)
            ->placeholder('sk-ant-…')
            ->helperText(fn (SiteSettingsService $settings) => match ($settings->anthropicKeySource()) {
              'admin' => 'Clé enregistrée ici (' . $settings->anthropicKeyHint() . '). Laissez vide pour la garder.',
              'env' => 'Clé du fichier .env utilisée (' . $settings->anthropicKeyHint() . '). Saisissez-en une ici pour la remplacer.',
              default => 'Aucune clé : la conseillère IA est arrêtée.',
            }),
          Select::make('bot_ai_model')
            ->label('Modèle')
            ->options(SiteSettingsService::AI_MODELS)
            ->placeholder('Celui du .env (BOT_AI_MODEL)'),
          Actions::make([
            Action::make('testAiKey')
              ->label('Tester la clé')
              ->icon(Heroicon::OutlinedShieldCheck)
              ->color('gray')
              ->action(function (SiteSettingsService $settings): void {
                $typed = trim((string) ($this->data['anthropic_api_key'] ?? ''));
                $key = $typed !== '' ? $typed : $settings->anthropicKey();

                if (!filled($key)) {
                  Notification::make()->danger()->title('Aucune clé à tester')->send();

                  return;
                }

                try {
                  $response = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])
                    ->acceptJson()->timeout(15)->get('https://api.anthropic.com/v1/models', ['limit' => 1]);
                } catch (\Throwable $exception) {
                  Notification::make()->danger()->title('API Claude injoignable')->body(mb_substr($exception->getMessage(), 0, 200))->send();

                  return;
                }

                $response->successful()
                  ? Notification::make()->success()->title('Clé valide')->body('La conseillère IA peut répondre.')->send()
                  : Notification::make()->danger()->title('Clé refusée (' . $response->status() . ')')
                    ->body((string) ($response->json('error.message') ?? 'Vérifiez la clé sur console.anthropic.com.'))->persistent()->send();
              }),
            Action::make('clearAiKey')
              ->label('Effacer la clé enregistrée ici')
              ->color('danger')
              ->link()
              ->visible(fn (SiteSettingsService $settings) => $settings->anthropicKeySource() === 'admin')
              ->requiresConfirmation()
              ->modalDescription('La clé du fichier .env sera de nouveau utilisée, s\'il y en a une.')
              ->action(function (SiteSettingsService $settings): void {
                $settings->setAnthropicKey(null);
                Notification::make()->success()->title('Clé effacée')->send();
              }),
          ]),
        ]),
    ]);
  }

  /**
   * Persiste les paramètres et vide le cache.
   *
   * @param SiteSettingsService $settings Service paramètres
   * @return void
   */
  public function save(SiteSettingsService $settings): void
  {
    $data = $this->form->getState();

    // Clé de l'IA : chiffrée, et seulement si une nouvelle a été saisie.
    $key = trim((string) ($data['anthropic_api_key'] ?? ''));
    $flexPayToken = trim((string) ($data['flexpay_api_token'] ?? ''));
    unset($data['anthropic_api_key'], $data['flexpay_api_token']);

    foreach (['flexpay_merchant', 'flexpay_shop_code', 'flexpay_gateway_mobile', 'flexpay_gateway_card', 'flexpay_gateway_check'] as $field) {
      if (array_key_exists($field, $data)) {
        $data[$field] = filled($data[$field]) ? trim((string) $data[$field]) : null;
      }
    }

    $settings->setMany($data);

    if ($flexPayToken !== '') {
      $settings->setFlexPayApiToken($flexPayToken);
      $this->data['flexpay_api_token'] = null;
    }

    if ($key !== '') {
      $settings->setAnthropicKey($key);
      $this->data['anthropic_api_key'] = null;
    }

    Notification::make()
      ->success()
      ->title('Paramètres enregistrés')
      ->send();
  }

  /**
   * Contenu principal de la page Filament.
   *
   * @param Schema $schema Schéma page
   * @return Schema Schéma configuré
   */
  public function content(Schema $schema): Schema
  {
    return $schema->components([
      Form::make([EmbeddedSchema::make('form')])
        ->id('shop-settings-form')
        ->livewireSubmitHandler('save')
        ->footer([
          Actions::make([
            Action::make('save')
              ->label('Enregistrer')
              ->submit('save')
              ->keyBindings(['mod+s']),
          ]),
        ]),
    ]);
  }
}
