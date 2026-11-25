<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\SiteSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Clé de l'API Claude saisie dans l'admin (Paramètres › Boutique) : chiffrée, prioritaire sur le .env.
 */
class BotAiKeySettingTest extends TestCase
{
  use RefreshDatabase;

  /**
   * @return void
   */
  public function test_the_admin_key_is_encrypted_and_used_before_the_env_key(): void
  {
    config(['services.anthropic.key' => 'sk-env', 'bot.api_key' => 'test-bot-key']);
    $settings = app(SiteSettingsService::class);

    $this->assertSame('env', $settings->anthropicKeySource());
    $this->assertSame('sk-env', $settings->anthropicKey());

    $settings->setAnthropicKey('sk-ant-nouvelle-1234');

    $stored = (string) Setting::query()->where('key', 'anthropic_api_key')->value('value')['value'];
    $this->assertStringNotContainsString('sk-ant-nouvelle', $stored);
    $this->assertSame('sk-ant-nouvelle-1234', $settings->anthropicKey());
    $this->assertSame('admin', $settings->anthropicKeySource());
    $this->assertSame('…1234', $settings->anthropicKeyHint());

    Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'Bonjour !']], 'stop_reason' => 'end_turn'])]);

    $this->postJson('/api/bot/v1/dialogue?bot_token=test-bot-key', ['phone' => '+243 82 123 4567', 'reponse' => 'bonjour'])
      ->assertOk()->assertJsonPath('text', 'Bonjour !');

    Http::assertSent(fn (Request $request) => $request->hasHeader('x-api-key', 'sk-ant-nouvelle-1234'));

    $settings->setAnthropicKey(null);
    $this->assertSame('sk-env', $settings->anthropicKey());
  }

  /**
   * @return void
   */
  public function test_the_chosen_model_is_used(): void
  {
    config(['services.anthropic.key' => 'sk-env', 'bot.api_key' => 'test-bot-key', 'bot.ai.model' => 'claude-haiku-4-5-20251001']);
    app(SiteSettingsService::class)->setMany(['bot_ai_model' => 'claude-sonnet-5-5']);

    Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'Oui']], 'stop_reason' => 'end_turn'])]);

    $this->postJson('/api/bot/v1/dialogue?bot_token=test-bot-key', ['phone' => '+243 82 123 4567', 'reponse' => 'bonjour'])->assertOk();

    Http::assertSent(fn (Request $request) => $request['model'] === 'claude-sonnet-5-5');
  }
}
