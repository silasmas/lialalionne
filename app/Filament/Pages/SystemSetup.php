<?php

namespace App\Filament\Pages;

use App\Services\EnvironmentFileService;
use App\Services\InstallationService;
use App\Services\SetupService;
use App\Services\SiteSettingsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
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

/**
 * Page admin : installation, maintenance et Coming Soon.
 */
class SystemSetup extends Page
{
  protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

  protected static string | \UnitEnum | null $navigationGroup = 'Paramètres';

  protected static ?int $navigationSort = -1;

  protected static ?string $navigationLabel = 'Installation';

  protected static ?string $title = 'Installation & système';

  protected static ?string $slug = 'system-setup';

  public function getSubheading(): ?string
  {
    return $this->systemStatusDescription();
  }

  /**
   * @var array<string, mixed>|null
   */
  public ?array $data = [];

  public string $selectedSeeder = 'Database\\Seeders\\DatabaseSeeder';

  /**
   * Charge les paramètres et l'état système.
   *
   * @param SiteSettingsService $settings Service paramètres
   * @param EnvironmentFileService $environment Service .env
   * @return void
   */
  public function mount(SiteSettingsService $settings, EnvironmentFileService $environment): void
  {
    $envValues = $environment->readEditableValues();

    // Ne jamais préremplir les secrets : un champ vide = conserver la valeur .env.
    foreach ($environment->editableKeys() as $key => $meta) {
      if (($meta['type'] ?? 'text') === 'password') {
        $envValues[$key] = null;
      }
    }

    // FlexPay : afficher d'abord les valeurs en base (paramètres boutique).
    $envValues['FLEXPAY_MARCHAND'] = $settings->flexPayMerchant()
      ?? $envValues['FLEXPAY_MARCHAND']
      ?? null;
    $envValues['FLEXPAY_GATEWAY_MOBILE'] = $settings->get('flexpay_gateway_mobile')
      ?: ($envValues['FLEXPAY_GATEWAY_MOBILE'] ?? null);
    $envValues['FLEXPAY_GATEWAY_CARD'] = $settings->get('flexpay_gateway_card')
      ?: ($envValues['FLEXPAY_GATEWAY_CARD'] ?? null);
    $envValues['FLEXPAY_GATEWAY_CHECK'] = $settings->get('flexpay_gateway_check')
      ?: ($envValues['FLEXPAY_GATEWAY_CHECK'] ?? null);
    $envValues['FLEXPAY_SHOP_CODE'] = $settings->get('flexpay_shop_code')
      ?: ($envValues['FLEXPAY_SHOP_CODE'] ?? null);

    $comingSoon = [
      'coming_soon_enabled' => $settings->get('coming_soon_enabled', false),
      'coming_soon_title' => $settings->comingSoonTitle(),
      'coming_soon_message' => $settings->comingSoonMessage(),
      'coming_soon_launch_at' => $settings->comingSoonLaunchAt(),
      'coming_soon_bypass_secret' => $settings->comingSoonBypassSecret(),
    ];

    $this->form->fill(array_merge($envValues, $comingSoon));
  }

  /**
   * Schéma par défaut du formulaire.
   *
   * @param Schema $schema Schéma Filament
   * @return Schema Schéma configuré
   */
  public function defaultForm(Schema $schema): Schema
  {
    return $schema->statePath('data');
  }

  /**
   * Champs de configuration système.
   *
   * @param Schema $schema Schéma Filament
   * @return Schema Schéma configuré
   */
  public function form(Schema $schema): Schema
  {
    $environment = app(EnvironmentFileService::class);

    $groupedFields = [
      'base' => [],
      'database' => [],
      'mail' => [],
      'flexpay' => [],
    ];

    foreach ($environment->editableKeys() as $key => $meta) {
      $group = $meta['group'] ?? 'base';

      if (($meta['type'] ?? 'text') === 'boolean') {
        $field = Select::make($key)
          ->label($meta['label'])
          ->options(['true' => 'true', 'false' => 'false'])
          ->native(false);
      } else {
        $field = TextInput::make($key)
          ->label($meta['label'])
          ->placeholder($meta['placeholder'] ?? null);

        if (($meta['type'] ?? 'text') === 'password') {
          // Secret non prérempli ; vide à l'enregistrement = conserver le .env.
          // dehydrated(true) pour que Livewire garde la saisie dans $this->data.
          $field->password()->revealable()->dehydrated(true);
        }

        if (($meta['type'] ?? 'text') === 'email') {
          $field->email();
        }

        // Pas de ->url() strict : une URL invalide bloquait toute la sauvegarde .env.
      }

      if (!empty($meta['helper'])) {
        $field->helperText($meta['helper']);
      }

      $groupedFields[$group][] = $field;
    }

    return $schema->components([
      Section::make('Application (.env)')
        ->description('Paramètres généraux lus et écrits dans le fichier .env.')
        ->schema($groupedFields['base'])
        ->columns(2),
      Section::make('Base de données (.env)')
        ->schema($groupedFields['database'])
        ->columns(2)
        ->collapsed(),
      Section::make('E-mail (.env)')
        ->schema($groupedFields['mail'])
        ->columns(2)
        ->collapsed(),
      Section::make('FlexPay')
        ->description('Identifiants stockés en paramètres boutique (base) — survivent aux déploiements. Une copie .env est aussi écrite en secours.')
        ->schema($groupedFields['flexpay'])
        ->columns(2),
      Section::make('Coming Soon')
        ->description('Affiche une page « bientôt disponible » et bloque la boutique publique.')
        ->schema([
          Toggle::make('coming_soon_enabled')
            ->label('Activer Coming Soon')
            ->live(),
          TextInput::make('coming_soon_title')
            ->label('Titre')
            ->maxLength(255),
          Textarea::make('coming_soon_message')
            ->label('Message')
            ->rows(3),
          DatePicker::make('coming_soon_launch_at')
            ->label('Date de sortie')
            ->native(false),
          TextInput::make('coming_soon_bypass_secret')
            ->label('Code accès manuel')
            ->helperText('Permet à l\'équipe d\'accéder à la boutique pendant Coming Soon.'),
        ])
        ->columns(2),
    ]);
  }

  /**
   * Actions d'en-tête (migrations, seeders, storage).
   *
   * @return array<int, Action>
   */
  protected function getHeaderActions(): array
  {
    return [
      Action::make('runMigrations')
        ->label('Migrations')
        ->icon(Heroicon::OutlinedArrowPath)
        ->action(function (SetupService $setup): void {
          $result = $setup->runMigrations();
          $this->notifyResult($result);
        }),
      Action::make('linkStorage')
        ->label('Storage link')
        ->icon(Heroicon::OutlinedLink)
        ->action(function (SetupService $setup): void {
          $result = $setup->linkStorage();
          $this->notifyResult($result);
        }),
      Action::make('createSuperAdmin')
        ->label('Super admin')
        ->icon(Heroicon::OutlinedUserPlus)
        ->form([
          TextInput::make('name')->label('Nom')->required(),
          TextInput::make('email')->label('E-mail')->email()->required(),
          TextInput::make('password')->label('Mot de passe')->password()->required()->minLength(8),
          TextInput::make('password_confirmation')->label('Confirmation')->password()->required()->same('password'),
        ])
        ->action(function (array $data, SetupService $setup): void {
          try {
            $result = $setup->createSuperAdmin($data['name'], $data['email'], $data['password']);
            $this->notifyResult($result);
          } catch (\Illuminate\Validation\ValidationException $exception) {
            Notification::make()
              ->danger()
              ->title(collect($exception->errors())->flatten()->first() ?? 'Erreur')
              ->send();
          }
        }),
      Action::make('runSeeders')
        ->label('Seeder')
        ->icon(Heroicon::OutlinedCircleStack)
        ->form([
          Select::make('seeder')
            ->label('Seeder')
            ->options(collect(app(SetupService::class)->availableSeeders())
              ->mapWithKeys(fn (string $class): array => [$class => class_basename(str_replace('\\', '/', $class))])
              ->all())
            ->default('Database\\Seeders\\DatabaseSeeder')
            ->required(),
        ])
        ->action(function (array $data, SetupService $setup): void {
          $result = $setup->runSeeders($data['seeder']);
          $this->notifyResult($result);
        }),
      Action::make('previewComingSoon')
        ->label('Voir Coming Soon')
        ->icon(Heroicon::OutlinedEye)
        ->url(fn (): string => route('coming-soon'))
        ->openUrlInNewTab(),
    ];
  }

  /**
   * Enregistre .env et Coming Soon.
   *
   * @param SetupService $setup Service setup
   * @param EnvironmentFileService $environment Service .env
   * @return void
   */
  public function save(SetupService $setup, EnvironmentFileService $environment, SiteSettingsService $settings): void
  {
    // Source de vérité = état Livewire brut ($this->data). getState() Filament
    // peut omettre des champs (password dehydraté, sections non touchées).
    $raw = is_array($this->data) ? $this->data : [];
    $data = $raw;

    try {
      $data = array_merge($raw, $this->form->getState());
    } catch (\Throwable) {
      // On continue avec $raw si la validation Filament bloque partiellement.
    }

    $passwordKeys = ['DB_PASSWORD', 'MAIL_PASSWORD', 'FLEXPAY_API_TOKEN'];
    $envPayload = [];

    foreach (array_keys($environment->editableKeys()) as $key) {
      if (!array_key_exists($key, $raw) && !array_key_exists($key, $data)) {
        continue;
      }

      $value = $raw[$key] ?? $data[$key] ?? null;

      // Champ secret vide = conserver la valeur déjà dans le .env.
      if (in_array($key, $passwordKeys, true) && !filled($value)) {
        continue;
      }

      $envPayload[$key] = is_string($value) ? $value : (is_scalar($value) || $value === null ? $value : null);
    }

    // FlexPay : forcer marchand + URLs depuis le formulaire affiché.
    foreach (['FLEXPAY_MARCHAND', 'FLEXPAY_GATEWAY_MOBILE', 'FLEXPAY_GATEWAY_CARD', 'FLEXPAY_GATEWAY_CHECK', 'FLEXPAY_SHOP_CODE'] as $flexKey) {
      if (array_key_exists($flexKey, $raw)) {
        $envPayload[$flexKey] = is_string($raw[$flexKey]) ? trim($raw[$flexKey]) : $raw[$flexKey];
      }
    }

    if (filled($raw['FLEXPAY_API_TOKEN'] ?? null)) {
      $envPayload['FLEXPAY_API_TOKEN'] = (string) $raw['FLEXPAY_API_TOKEN'];
    }

    $envResult = $setup->saveEnvironment($envPayload);
    $comingSoonResult = $setup->saveComingSoonSettings([
      'coming_soon_enabled' => (bool) ($data['coming_soon_enabled'] ?? $raw['coming_soon_enabled'] ?? false),
      'coming_soon_title' => (string) ($data['coming_soon_title'] ?? $raw['coming_soon_title'] ?? ''),
      'coming_soon_message' => (string) ($data['coming_soon_message'] ?? $raw['coming_soon_message'] ?? ''),
      'coming_soon_launch_at' => $data['coming_soon_launch_at'] ?? $raw['coming_soon_launch_at'] ?? null,
      'coming_soon_bypass_secret' => $data['coming_soon_bypass_secret'] ?? $raw['coming_soon_bypass_secret'] ?? null,
    ]);

    if (!$envResult['success']) {
      Notification::make()->danger()->title($envResult['message'])->send();

      return;
    }

    if (!$comingSoonResult['success']) {
      Notification::make()->danger()->title($comingSoonResult['message'])->send();

      return;
    }

    // FlexPay : source de vérité = table settings (survit aux déploiements).
    $flexSettings = [];

    if (array_key_exists('FLEXPAY_MARCHAND', $raw)) {
      $flexSettings['flexpay_merchant'] = trim((string) $raw['FLEXPAY_MARCHAND']);
    }

    if (filled($raw['FLEXPAY_API_TOKEN'] ?? null)) {
      $flexSettings['flexpay_api_token'] = (string) $raw['FLEXPAY_API_TOKEN'];
    }

    foreach ([
      'FLEXPAY_GATEWAY_MOBILE' => 'flexpay_gateway_mobile',
      'FLEXPAY_GATEWAY_CARD' => 'flexpay_gateway_card',
      'FLEXPAY_GATEWAY_CHECK' => 'flexpay_gateway_check',
    ] as $envKey => $settingKey) {
      if (array_key_exists($envKey, $raw) && filled($raw[$envKey])) {
        $flexSettings[$settingKey] = trim((string) $raw[$envKey]);
      }
    }

    // Code shop : vide = plus de shop (le paiement repart sur le compte marchand).
    if (array_key_exists('FLEXPAY_SHOP_CODE', $raw)) {
      $flexSettings['flexpay_shop_code'] = filled($raw['FLEXPAY_SHOP_CODE']) ? trim((string) $raw['FLEXPAY_SHOP_CODE']) : null;
    }

    if ($flexSettings !== []) {
      $settings->setMany($flexSettings);
    }

    // Recharge depuis le .env réel pour confirmer la persistance à l'écran.
    $freshEnv = $environment->readEditableValues();
    $tokenSaved = $settings->flexPayApiToken() !== null
      || filled($freshEnv['FLEXPAY_API_TOKEN'] ?? null);

    foreach ($environment->editableKeys() as $key => $meta) {
      if (($meta['type'] ?? 'text') === 'password') {
        $freshEnv[$key] = null;
      }
    }

    $this->form->fill(array_merge($freshEnv, [
      'coming_soon_enabled' => $data['coming_soon_enabled'] ?? false,
      'coming_soon_title' => $data['coming_soon_title'] ?? '',
      'coming_soon_message' => $data['coming_soon_message'] ?? '',
      'coming_soon_launch_at' => $data['coming_soon_launch_at'] ?? null,
      'coming_soon_bypass_secret' => $data['coming_soon_bypass_secret'] ?? null,
    ]));

    $merchant = (string) ($settings->flexPayMerchant() ?? $freshEnv['FLEXPAY_MARCHAND'] ?? '');
    $body = $merchant !== ''
      ? "FlexPay marchand : {$merchant} (enregistré en paramètres boutique)."
      : 'FlexPay marchand encore vide — le paiement restera en mode simulation.';
    $body .= $tokenSaved
      ? ' Jeton API présent.'
      : ' Jeton API manquant : collez-le puis enregistrez.';

    Notification::make()
      ->success()
      ->title('Paramètres enregistrés')
      ->body($body)
      ->send();
  }

  /**
   * Génère APP_KEY.
   *
   * @param SetupService $setup Service setup
   * @return void
   */
  public function generateAppKey(SetupService $setup): void
  {
    $this->notifyResult($setup->generateAppKey());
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
        ->id('system-setup-form')
        ->livewireSubmitHandler('save')
        ->footer([
          Actions::make([
            Action::make('generateAppKey')
              ->label('Générer APP_KEY')
              ->action('generateAppKey'),
            Action::make('save')
              ->label('Enregistrer')
              ->submit('save')
              ->keyBindings(['mod+s']),
          ]),
        ]),
    ]);
  }

  /**
   * Résumé textuel de l'état système.
   *
   * @return string Description
   */
  private function systemStatusDescription(): string
  {
    $status = app(InstallationService::class)->statusSummary();
    $pending = count($status['pending_migrations'] ?? []);

    return sprintf(
      'BDD : %s · Migrations en attente : %d · Storage : %s · Admin : %s · Installé : %s',
      ($status['database_connection'] ?? false) ? 'OK' : 'KO',
      $pending,
      ($status['storage_linked'] ?? false) ? 'OK' : 'KO',
      ($status['admin_user'] ?? false) ? 'OK' : 'KO',
      ($status['installed'] ?? false) ? 'oui' : 'non'
    );
  }

  /**
   * Affiche une notification Filament depuis un résultat d'action.
   *
   * @param array{success: bool, message: string} $result Résultat action
   * @return void
   */
  private function notifyResult(array $result): void
  {
    $notification = Notification::make()->title($result['message']);

    if ($result['success']) {
      $notification->success()->send();

      return;
    }

    $notification->danger()->send();
  }
}
