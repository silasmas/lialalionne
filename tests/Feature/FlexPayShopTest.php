<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use App\Services\FlexPayService;
use App\Services\SiteSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Shop FlexPay : marchand, jeton, code shop et adresses réglés dans Installation (sinon le .env).
 */
class FlexPayShopTest extends TestCase
{
  use RefreshDatabase;

  private function order(): Order
  {
    return Order::query()->create([
      'order_number' => 'LL-SHOP-001',
      'user_id' => User::factory()->create(['is_admin' => false])->id,
      'status' => OrderStatus::Pending,
      'payment_method' => PaymentMethod::Stripe,
      'subtotal' => 25000, 'shipping_amount' => 0, 'discount_amount' => 0, 'tax_amount' => 0,
      'total' => 25000, 'currency' => 'CDF', 'fulfillment_type' => 'pickup',
    ]);
  }

  public function testTheShopSettingsOfTheAdminAreSentToFlexPay(): void
  {
    config(['services.flexpay.merchant' => 'ancien', 'services.flexpay.token' => 'jeton-env']);
    $settings = app(SiteSettingsService::class);
    $settings->setMany([
      'flexpay_merchant' => 'SDEVELOPPE',
      'flexpay_shop_code' => 'shop-lia',
      'flexpay_gateway_mobile' => 'https://beta-corporateapi.flexpaie.com/api/rest/v2/paymentService',
      'flexpay_gateway_card' => 'https://beta-corporateapi.flexpaie.com/api/rest/v2/paymentService',
      'flexpay_api_token' => "Bearer\n jeton-beta ",
    ]);

    Http::fake(['*' => Http::response(['code' => '0', 'orderNumber' => 'FP-1', 'url' => 'https://pay.test/x'])]);

    $order = $this->order();
    app(FlexPayService::class)->initiateMobilePayment($order, '0991234567');
    app(FlexPayService::class)->initiateCardPayment($order);

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/v2/paymentService')
      && $r->hasHeader('Authorization', 'Bearer jeton-beta')
      && $r['merchant'] === 'SDEVELOPPE' && $r['shop_code'] === 'shop-lia' && $r['type'] === '1'
      && $r['phone'] === '243991234567');
    Http::assertSent(fn (Request $r) => $r['type'] === '2' && $r['shop_code'] === 'shop-lia' && ! isset($r['authorization']));
  }

  public function testWithoutAdminSettingsNothingChanges(): void
  {
    config(['services.flexpay.merchant' => 'LIA', 'services.flexpay.token' => 'jeton-env',
      'services.flexpay.gateway_mobile' => 'https://backend.flexpay.cd/api/rest/v1/paymentService']);
    Http::fake(['*' => Http::response(['code' => '0', 'orderNumber' => 'FP-2'])]);

    app(FlexPayService::class)->initiateMobilePayment($this->order(), '0812345678');

    Http::assertSent(fn (Request $r) => $r->url() === 'https://backend.flexpay.cd/api/rest/v1/paymentService'
      && $r->hasHeader('Authorization', 'Bearer jeton-env') && $r['merchant'] === 'LIA' && ! isset($r['shop_code']));
  }
  public function testVerificationFindsTheRightCheckAddressAndSpotsARefusal(): void
  {
    app(SiteSettingsService::class)->setMany([
      'flexpay_merchant' => 'SDEVELOPPE', 'flexpay_api_token' => 'jeton-beta',
      'flexpay_gateway_mobile' => 'https://beta-corporateapi.flexpaie.com/api/rest/v2/paymentService',
      'flexpay_gateway_check' => 'https://mauvaise.adresse.test/check',
    ]);

    Http::fake([
      'mauvaise.adresse.test/*' => Http::response('Not Found', 404),
      'beta-corporateapi.flexpaie.com/api/rest/v1/check/FP-OK' => Http::response(['code' => '0', 'transaction' => ['status' => '0', 'reference' => 'X']]),
      'beta-corporateapi.flexpaie.com/api/rest/v1/check/FP-KO' => Http::response(['code' => '0', 'transaction' => ['status' => '4', 'message' => 'Solde insuffisant']]),
      '*' => Http::response(['code' => '1', 'message' => 'Aucune transaction'], 200),
    ]);

    $ok = app(FlexPayService::class)->checkTransaction('FP-OK', 'LL-1');
    $this->assertTrue($ok['success']);

    $ko = app(FlexPayService::class)->checkTransaction('FP-KO');
    $this->assertFalse($ko['success']);
    $this->assertTrue($ko['failed']);
    $this->assertSame('Solde insuffisant', $ko['message']);
  }

}
