<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Talks to Maya Checkout (https://developers.maya.ph): creates the hosted checkout page and asks Maya
// whether it was paid. The public key may only create checkouts; the secret key reads payment results.
class MayaCheckout
{
    public function isConfigured(): bool
    {
        return filled(config('maya.public_key')) && filled(config('maya.secret_key'));
    }

    private function base(): string
    {
        return rtrim((string) config('maya.base_url'), '/');
    }

    private function timeout(): int
    {
        return (int) config('maya.timeout', 15);
    }

    /**
     * Creates the checkout and returns ['checkoutId' => ..., 'redirectUrl' => ...]: the pet owner is sent
     * to redirectUrl, Maya's hosted payment page. Throws when Maya cannot be reached or refuses.
     */
    // How Maya's payment page looks (logo, tab title, colour). Maya keeps this per merchant key, and the public
    // sandbox keys are shared with other developers who can overwrite it. So it is sent again before every checkout.
    public static function brandingPayload(array $overrides = []): array
    {
        $logo = rtrim((string) config('app.url'), '/') . '/images/furrhouse-logo.jpeg';

        return array_merge([
            'logoUrl' => $logo,
            'iconUrl' => $logo,
            'appleTouchIconUrl' => $logo,
            'customTitle' => 'Furrhouse Veterinary Clinic',
            'colorScheme' => '#6FA828',
            'hideReceiptInput' => false,
            'skipResultPage' => false,
            'showMerchantName' => false,
            'redirectTimer' => 5,
        ], $overrides);
    }

    // Sets the look right now. Never stops a payment if Maya does not answer.
    private function applyBranding(): void
    {
        if (!config('maya.branding', true) || blank(config('maya.secret_key'))) {
            return;
        }

        try {
            Http::withBasicAuth((string) config('maya.secret_key'), '')
                ->acceptJson()
                ->asJson()
                ->timeout(6)
                ->post($this->base() . '/payments/v1/customizations', self::brandingPayload());
        } catch (\Throwable $e) {
            Log::info('Maya branding was not applied: ' . $e->getMessage());
        }
    }

    public function create(string $requestRef, float $amount, string $itemName, ?User $buyer, array $urls): array
    {
        $value = round($amount, 2);

        $this->applyBranding();

        $payload = [
            'totalAmount' => ['value' => $value, 'currency' => 'PHP'],
            'items' => [[
                'name' => mb_substr($itemName, 0, 100),
                'quantity' => 1,
                'amount' => ['value' => $value],
                'totalAmount' => ['value' => $value],
            ]],
            'redirectUrl' => [
                'success' => $urls['success'],
                'failure' => $urls['failure'],
                'cancel' => $urls['cancel'],
            ],
            'requestReferenceNumber' => $requestRef,
        ];

        if ($buyer) {
            $payload['buyer'] = [
                'firstName' => (string) $buyer->first_name,
                'lastName' => (string) $buyer->last_name,
                'contact' => ['email' => (string) $buyer->email],
            ];
        }

        $response = Http::withBasicAuth((string) config('maya.public_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout())
            ->post($this->base() . '/checkout/v1/checkouts', $payload);

        if (!$response->successful() || !$response->json('checkoutId') || !$response->json('redirectUrl')) {
            throw new \RuntimeException('Maya answered ' . $response->status() . ': ' . mb_substr($response->body(), 0, 300));
        }

        return [
            'checkoutId' => (string) $response->json('checkoutId'),
            'redirectUrl' => (string) $response->json('redirectUrl'),
        ];
    }

    /**
     * Asks Maya what happened to the payment. Returns 'paid', 'failed' or 'pending'.
     * We look it up by our own reference number first, then by Maya's checkout id.
     */
    public function status(string $requestRef, ?string $checkoutId, float $expectedAmount): string
    {
        $paths = ['/payments/v1/payment-rrns/' . rawurlencode($requestRef)];
        if ($checkoutId) {
            $paths[] = '/payments/v1/payments/' . rawurlencode($checkoutId);
        }

        $sawFailure = false;

        foreach ($paths as $path) {
            $response = Http::withBasicAuth((string) config('maya.secret_key'), '')
                ->acceptJson()
                ->timeout($this->timeout())
                ->get($this->base() . $path);

            if ($response->status() === 404) {
                continue;           // Maya has no payment attempt for it yet
            }

            if (!$response->successful()) {
                Log::warning('Maya status check ' . $path . ' answered ' . $response->status() . ': ' . mb_substr($response->body(), 0, 200));
                continue;
            }

            $state = $this->interpret($response->json(), $expectedAmount);

            if ($state === 'paid') {
                return 'paid';
            }
            if ($state === 'failed') {
                $sawFailure = true;
            }
        }

        return $sawFailure ? 'failed' : 'pending';
    }

    // Maya may answer with one payment or a list of attempts. A successful one wins.
    private function interpret($json, float $expectedAmount): string
    {
        if (!is_array($json) || $json === []) {
            return 'pending';
        }

        $payments = array_is_list($json) ? $json : [$json];
        $failed = false;

        foreach ($payments as $p) {
            if (!is_array($p)) {
                continue;
            }

            $status = strtoupper((string) ($p['status'] ?? ''));
            $paymentStatus = strtoupper((string) ($p['paymentStatus'] ?? ''));

            $paid = ($p['isPaid'] ?? false) === true
                || $status === 'PAYMENT_SUCCESS'
                || $paymentStatus === 'PAYMENT_SUCCESS';

            if ($paid) {
                // The amount Maya charged must be the amount we asked for.
                if (isset($p['amount']) && is_numeric($p['amount']) && abs((float) $p['amount'] - $expectedAmount) > 0.01) {
                    Log::warning('Maya amount mismatch: asked ' . $expectedAmount . ', paid ' . $p['amount']);

                    return 'failed';
                }

                return 'paid';
            }

            if (in_array($status, ['PAYMENT_FAILED', 'PAYMENT_EXPIRED', 'PAYMENT_CANCELLED', 'AUTH_FAILED', 'VOIDED'], true)
                || in_array($paymentStatus, ['PAYMENT_FAILED', 'PAYMENT_EXPIRED', 'PAYMENT_CANCELLED'], true)) {
                $failed = true;
            }
        }

        return $failed ? 'failed' : 'pending';
    }
}