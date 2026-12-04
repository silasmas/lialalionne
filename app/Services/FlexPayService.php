<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Intégration passerelle FlexPay (Mobile Money + carte bancaire RDC).
 */
class FlexPayService
{
  /**
   * @param SiteSettingsService $settings Paramètres boutique (source prioritaire)
   */
  public function __construct(
    private readonly SiteSettingsService $settings,
  ) {
  }

  /**
   * Indique si FlexPay est configuré (token + marchand).
   *
   * @return bool True si prêt pour production
   */
  public function isConfigured(): bool
  {
    return $this->settings->isFlexPayConfigured();
  }

  /**
   * Initie un paiement Mobile Money FlexPay (push USSD).
   *
   * @param Order $order Commande en attente
   * @param string $phone Numéro 243XXXXXXXXX
   * @return array{order_number: string, message: string}
   */
  public function initiateMobilePayment(Order $order, string $phone): array
  {
    $reference = $this->buildReference($order);
    $phone = $this->normalizePhone($phone);

    $response = Http::withToken((string) $this->settings->flexPayApiToken())
      ->acceptJson()
      ->post($this->settings->flexPayGatewayMobile(), [
        'merchant' => $this->settings->flexPayMerchant(),
        ...$this->shop(),
        'type' => '1',
        'phone' => $phone,
        'reference' => $reference,
        'amount' => $this->formatAmount($order->total),
        'currency' => strtoupper($order->currency),
        'callbackUrl' => route('payment.webhook.flexpay'),
      ]);

    $body = $response->json() ?? [];

    if (!$response->successful() || ($body['code'] ?? '1') !== '0') {
      Log::error('FlexPay mobile initiate failed', ['body' => $body, 'status' => $response->status()]);
      throw ValidationException::withMessages([
        'phone' => $body['message'] ?? 'Impossible d\'initier le paiement Mobile Money.',
      ]);
    }

    return [
      'order_number' => (string) ($body['orderNumber'] ?? $reference),
      'message' => (string) ($body['message'] ?? 'Validez le paiement sur votre téléphone.'),
      'reference' => $reference,
    ];
  }

  /**
   * Initie un paiement par carte via la passerelle FlexPay.
   *
   * @param Order $order Commande en attente
   * @return array{redirect_url: string, order_number: string|null}
   */
  public function initiateCardPayment(Order $order): array
  {
    $reference = $this->buildReference($order);
    $cancelUrl = route('checkout.cancel', ['order' => $order->order_number]);

    // Format de la passerelle carte FlexPay (v1.1) : champs en snake_case et
    // jeton dans le corps (« authorization »), comme l'intégration Rachoux
    // Traiteur qui fonctionne en production.
    $gateway = $this->settings->flexPayGatewayCard();

    // Shop / API corporate (paymentService) : même service que le Mobile Money, type « 2 »,
    // jeton dans l'en-tête. Sinon, passerelle carte v1.1, comme avant.
    $response = str_contains(strtolower($gateway), 'paymentservice')
      ? Http::timeout(30)->withToken((string) $this->settings->flexPayApiToken())->acceptJson()
        ->post($gateway, [
          'merchant' => $this->settings->flexPayMerchant(),
          ...$this->shop(),
          'type' => '2',
          'reference' => $reference,
          'amount' => $this->formatAmount($order->total),
          'currency' => strtoupper($order->currency),
          'description' => 'Commande ' . $order->order_number,
          'callbackUrl' => route('payment.webhook.flexpay'),
          'approve_url' => route('checkout.success') . '?session_id=' . $reference,
          'cancel_url' => $cancelUrl,
          'decline_url' => $cancelUrl,
          'home_url' => route('home'),
        ])
      : Http::timeout(30)
      ->post($gateway, [
        'authorization' => 'Bearer ' . $this->settings->flexPayApiToken(),
        'merchant' => $this->settings->flexPayMerchant(),
        'reference' => $reference,
        'amount' => $this->formatAmount($order->total),
        'currency' => strtoupper($order->currency),
        'description' => 'Commande ' . $order->order_number,
        'callback_url' => route('payment.webhook.flexpay'),
        'approve_url' => route('checkout.success') . '?session_id=' . $reference,
        'cancel_url' => $cancelUrl,
        'decline_url' => $cancelUrl,
        'home_url' => route('home'),
      ]);

    $body = $response->json() ?? [];
    $redirectUrl = $body['url'] ?? $body['link'] ?? $body['data']['link'] ?? null;

    if (!$response->successful() || (string) ($body['code'] ?? '0') !== '0' || !$redirectUrl) {
      Log::error('FlexPay card initiate failed', ['body' => $body, 'status' => $response->status(), 'reference' => $reference]);
      throw ValidationException::withMessages([
        'payment' => $body['message'] ?? 'La passerelle n\'a pas renvoyé d\'URL de paiement. Réessayez ou choisissez Mobile Money.',
      ]);
    }

    return [
      'redirect_url' => $redirectUrl,
      'order_number' => $body['orderNumber'] ?? null,
      'reference' => $reference,
    ];
  }

  /**
   * Vérifie le statut d'une transaction FlexPay.
   *
   * @param string $orderNumber Référence FlexPay (orderNumber)
   * @return array{success: bool, status: string|null, reference: string|null}
   */
  public function checkTransaction(string $orderNumber): array
  {
    // Doc FlexPay : GET https://apicheck.flexpaie.com/api/rest/v1/check/{orderNumber}.
    $url = rtrim($this->settings->flexPayGatewayCheck(), '/') . '/' . rawurlencode($orderNumber);

    $response = Http::withToken((string) $this->settings->flexPayApiToken())
      ->acceptJson()
      ->timeout(20)
      ->get($url);

    $body = $response->json() ?? [];

    if (!$response->successful() || (string) ($body['code'] ?? '1') !== '0') {
      Log::warning('FlexPay check failed', [
        'order_number' => $orderNumber,
        'url' => $url,
        'http_status' => $response->status(),
        'body' => $body,
      ]);

      return ['success' => false, 'status' => null, 'reference' => null];
    }

    $transaction = $body['transaction'] ?? [];
    $success = (string) ($transaction['status'] ?? '1') === '0';

    return [
      'success' => $success,
      'status' => $transaction['status'] ?? null,
      'reference' => $transaction['reference'] ?? null,
    ];
  }

  /**
   * Traite le callback FlexPay (Mobile Money ou carte).
   *
   * @param array<string, mixed> $payload Corps POST callback
   * @return bool True si paiement réussi
   */
  public function isSuccessfulCallback(array $payload): bool
  {
    return (string) ($payload['code'] ?? '1') === '0';
  }

  /**
   * Extrait la référence marchand depuis le callback.
   *
   * @param array<string, mixed> $payload Corps POST callback
   * @return string|null Référence interne
   */
  public function callbackReference(array $payload): ?string
  {
    return $payload['reference'] ?? null;
  }

  /**
   * Extrait l'orderNumber FlexPay depuis le callback.
   *
   * @param array<string, mixed> $payload Corps POST callback
   * @return string|null Order number FlexPay
   */
  public function callbackOrderNumber(array $payload): ?string
  {
    return $payload['orderNumber'] ?? null;
  }

  /**
   * Champ « shop_code » du corps, seulement quand un code shop est renseigné.
   *
   * @return array{shop_code?: string}
   */
  private function shop(): array
  {
    $code = $this->settings->flexPayShopCode();

    return $code === null ? [] : ['shop_code' => $code];
  }

  /**
   * Génère une référence unique pour FlexPay.
   *
   * @param Order $order Commande source
   * @return string Référence transaction
   */
  private function buildReference(Order $order): string
  {
    // Suffixe unique : FlexPay refuse une référence déjà utilisée, or la
    // cliente peut relancer le paiement (autre numéro, autre devise, carte).
    return 'LL-' . $order->order_number . '-' . strtoupper(Str::random(4));
  }

  /**
   * Normalise un numéro Mobile Money congolais.
   *
   * @param string $phone Numéro saisi
   * @return string Numéro format 243XXXXXXXXX
   */
  private function normalizePhone(string $phone): string
  {
    $digits = preg_replace('/\D+/', '', $phone) ?? '';

    if (str_starts_with($digits, '0')) {
      $digits = '243' . substr($digits, 1);
    }

    if (!str_starts_with($digits, '243')) {
      $digits = '243' . $digits;
    }

    return $digits;
  }

  /**
   * Formate un montant pour l'API FlexPay.
   *
   * @param float|string $amount Montant décimal
   * @return string Montant string
   */
  private function formatAmount(float|string $amount): string
  {
    return number_format((float) $amount, 2, '.', '');
  }
}
