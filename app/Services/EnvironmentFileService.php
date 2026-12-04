<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/**
 * Lecture et mise à jour sélective du fichier .env.
 */
class EnvironmentFileService
{
  /**
   * Clés .env modifiables depuis l'assistant d'installation et l'admin.
   *
   * @return array<string, array{label: string, type: string, group?: string, placeholder?: string, helper?: string}>
   */
  public function editableKeys(): array
  {
    return [
      'APP_NAME' => ['label' => 'Nom du site', 'type' => 'text', 'group' => 'base', 'placeholder' => 'Lialalionne'],
      'APP_URL' => ['label' => 'URL du site', 'type' => 'url', 'group' => 'base', 'placeholder' => 'http://127.0.0.1:4000'],
      'APP_ENV' => [
        'label' => 'Environnement',
        'type' => 'text',
        'group' => 'base',
        'placeholder' => 'production',
        'helper' => 'En production : production (pas local).',
      ],
      'APP_DEBUG' => [
        'label' => 'Mode debug',
        'type' => 'boolean',
        'group' => 'base',
        'helper' => 'En production : false.',
      ],
      'DB_CONNECTION' => ['label' => 'Driver BDD', 'type' => 'text', 'group' => 'database', 'placeholder' => 'mysql'],
      'DB_HOST' => [
        'label' => 'Hôte BDD',
        'type' => 'text',
        'group' => 'database',
        'placeholder' => '127.0.0.1',
        'helper' => 'Utilisez 127.0.0.1 (pas localhost) sur Hostinger / mutualisé.',
      ],
      'DB_PORT' => ['label' => 'Port BDD', 'type' => 'text', 'group' => 'database', 'placeholder' => '3306'],
      'DB_DATABASE' => ['label' => 'Base de données', 'type' => 'text', 'group' => 'database'],
      'DB_USERNAME' => ['label' => 'Utilisateur BDD', 'type' => 'text', 'group' => 'database'],
      'DB_PASSWORD' => ['label' => 'Mot de passe BDD', 'type' => 'password', 'group' => 'database'],
      'MAIL_MAILER' => ['label' => 'Mailer', 'type' => 'text', 'group' => 'mail', 'placeholder' => 'smtp'],
      'MAIL_HOST' => ['label' => 'Hôte SMTP', 'type' => 'text', 'group' => 'mail'],
      'MAIL_PORT' => ['label' => 'Port SMTP', 'type' => 'text', 'group' => 'mail'],
      'MAIL_USERNAME' => ['label' => 'Utilisateur SMTP', 'type' => 'text', 'group' => 'mail'],
      'MAIL_PASSWORD' => ['label' => 'Mot de passe SMTP', 'type' => 'password', 'group' => 'mail'],
      'MAIL_FROM_ADDRESS' => ['label' => 'E-mail expéditeur', 'type' => 'email', 'group' => 'mail'],
      'MAIL_FROM_NAME' => ['label' => 'Nom expéditeur', 'type' => 'text', 'group' => 'mail'],
      'FLEXPAY_MARCHAND' => [
        'label' => 'FlexPay — Code marchand',
        'type' => 'text',
        'group' => 'flexpay',
        'placeholder' => 'VOTRE_CODE_MARCHAND',
        'helper' => 'Identifiant marchand fourni par FlexPay (Mobile Money + carte).',
      ],
      'FLEXPAY_API_TOKEN' => [
        'label' => 'FlexPay — Jeton API',
        'type' => 'password',
        'group' => 'flexpay',
        'helper' => 'Laisser vide pour conserver le jeton actuel.',
      ],
      'FLEXPAY_GATEWAY_MOBILE' => [
        'label' => 'FlexPay — URL Mobile Money',
        'type' => 'url',
        'group' => 'flexpay',
        'placeholder' => 'https://backend.flexpay.cd/api/rest/v1/paymentService',
      ],
      'FLEXPAY_GATEWAY_CARD' => [
        'label' => 'FlexPay — URL carte',
        'type' => 'url',
        'group' => 'flexpay',
        'placeholder' => 'https://cardpayment.flexpay.cd/v1.1/pay',
      ],
      'FLEXPAY_GATEWAY_CHECK' => [
        'label' => 'FlexPay — URL vérification',
        'type' => 'url',
        'group' => 'flexpay',
        'placeholder' => 'https://apicheck.flexpaie.com/api/rest/v1/check',
      ],
      'FLEXPAY_SHOP_CODE' => [
        'label' => 'FlexPay — Code shop',
        'type' => 'text',
        'group' => 'flexpay',
        'helper' => 'Shop ouvert par FlexPay sous le code marchand : l’argent arrive sur ce shop. Vide : paiement sans shop.',
      ],
    ];
  }

  /**
   * Indique si le fichier .env existe.
   *
   * @return bool True si présent
   */
  public function exists(): bool
  {
    return is_file($this->path());
  }

  /**
   * Lit les clés éditables depuis le .env.
   *
   * @return array<string, string|null> Valeurs par clé
   */
  public function readEditableValues(): array
  {
    $parsed = $this->parseFile();
    $values = [];

    foreach (array_keys($this->editableKeys()) as $key) {
      $values[$key] = $parsed[$key] ?? null;
    }

    return $values;
  }

  /**
   * Met à jour les clés fournies dans le .env.
   *
   * Gère les espaces autour du « = », les doublons de clés, et vérifie
   * que l'écriture a bien persisté (sinon exception).
   *
   * @param array<string, string|null> $values Paires clé/valeur
   * @return void
   */
  public function update(array $values): void
  {
    if (!$this->exists()) {
      throw new RuntimeException('Le fichier .env est introuvable.');
    }

    $path = $this->path();
    $lines = file($path, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
      throw new RuntimeException('Impossible de lire le fichier .env.');
    }

    $allowedKeys = array_keys($this->editableKeys());
    $normalized = [];

    foreach ($values as $key => $value) {
      if (!in_array($key, $allowedKeys, true)) {
        continue;
      }

      if ($key === 'DB_HOST' && is_string($value) && strtolower(trim($value)) === 'localhost') {
        $value = '127.0.0.1';
      }

      $normalized[$key] = $this->formatValue((string) ($value ?? ''));
    }

    if ($normalized === []) {
      return;
    }

    $writtenKeys = [];
    $output = [];

    foreach ($lines as $line) {
      $trimmed = trim($line);

      if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
        $output[] = $line;
        continue;
      }

      [$rawKey] = explode('=', $trimmed, 2);
      $key = trim($rawKey);

      if (!array_key_exists($key, $normalized)) {
        $output[] = $line;
        continue;
      }

      // Première occurrence : on remplace. Les doublons suivants sont ignorés.
      if (!isset($writtenKeys[$key])) {
        $output[] = $key . '=' . $normalized[$key];
        $writtenKeys[$key] = true;
      }
    }

    foreach ($normalized as $key => $formatted) {
      if (!isset($writtenKeys[$key])) {
        $output[] = $key . '=' . $formatted;
      }
    }

    $content = implode(PHP_EOL, $output) . PHP_EOL;
    $bytes = file_put_contents($path, $content, LOCK_EX);

    if ($bytes === false) {
      throw new RuntimeException('Impossible d\'écrire le fichier .env (droits insuffisants ?).');
    }

    clearstatcache(true, $path);

    $verified = $this->parseFile();

    foreach ($normalized as $key => $formatted) {
      $expected = $this->unquote($formatted);
      $actual = $verified[$key] ?? null;

      if ((string) $actual !== (string) $expected) {
        throw new RuntimeException(
          "La clé {$key} n'a pas été enregistrée correctement dans le .env (lu : « {$actual} »)."
        );
      }
    }
  }

  /**
   * Génère APP_KEY via Artisan si absent.
   *
   * @return string Clé générée ou existante
   */
  public function ensureAppKey(): string
  {
    $current = env('APP_KEY');

    if (!empty($current)) {
      return $current;
    }

    Artisan::call('key:generate', ['--force' => true, '--show' => true]);

    return trim(Artisan::output());
  }

  /**
   * Indique si APP_KEY est renseignée.
   *
   * @return bool True si configurée
   */
  public function hasAppKey(): bool
  {
    if ((string) config('app.key') !== '') {
      return true;
    }

    return !empty($this->parseFile()['APP_KEY'] ?? null);
  }

  /**
   * Indique si la configuration base de données minimale est présente.
   *
   * @return bool True si DB_DATABASE est renseigné
   */
  public function hasDatabaseConfig(): bool
  {
    $default = (string) config('database.default');
    $database = (string) config("database.connections.{$default}.database");

    if ($default !== '' && $database !== '') {
      return true;
    }

    $parsed = $this->parseFile();

    return !empty($parsed['DB_DATABASE']) && !empty($parsed['DB_CONNECTION']);
  }

  /**
   * @return string Chemin absolu du .env
   */
  private function path(): string
  {
    return base_path('.env');
  }

  /**
   * Parse le fichier .env en tableau associatif.
   *
   * @return array<string, string> Variables d'environnement
   */
  private function parseFile(): array
  {
    if (!$this->exists()) {
      return [];
    }

    $parsed = [];
    $lines = file($this->path(), FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
      return [];
    }

    foreach ($lines as $line) {
      $line = trim($line);

      if ($line === '' || str_starts_with($line, '#')) {
        continue;
      }

      if (!str_contains($line, '=')) {
        continue;
      }

      [$key, $value] = explode('=', $line, 2);
      $parsed[trim($key)] = $this->unquote(trim($value));
    }

    return $parsed;
  }

  /**
   * Formate une valeur pour écriture dans le .env.
   *
   * @param string $value Valeur brute
   * @return string Valeur échappée
   */
  private function formatValue(string $value): string
  {
    if ($value === '') {
      return '';
    }

    if (preg_match('/[\s#="\']/', $value) === 1) {
      return '"' . str_replace('"', '\"', $value) . '"';
    }

    return $value;
  }

  /**
   * Retire les guillemets d'une valeur .env.
   *
   * @param string $value Valeur lue
   * @return string Valeur nettoyée
   */
  private function unquote(string $value): string
  {
    if (
      (str_starts_with($value, '"') && str_ends_with($value, '"'))
      || (str_starts_with($value, "'") && str_ends_with($value, "'"))
    ) {
      return substr($value, 1, -1);
    }

    return $value;
  }
}
