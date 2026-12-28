<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Application;

/**
 * Configurable Payment Gateway Integration Layer (Razorpay / Stripe).
 * IMPORTANT: Never pretends a payment succeeded without real credentials & gateway verification.
 */
final class PaymentGatewayService
{
    public static function activeGateway(): string
    {
        return strtolower((string) Application::config('payment.gateway', 'disabled'));
    }

    public static function isConfigured(): bool
    {
        $gw = self::activeGateway();
        if ($gw === 'razorpay') {
            return !empty(Application::config('payment.razorpay.key_id'))
                && !empty(Application::config('payment.razorpay.key_secret'));
        }
        if ($gw === 'stripe') {
            return !empty(Application::config('payment.stripe.secret_key'));
        }
        return false;
    }

    public static function verifyRazorpaySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) Application::config('payment.razorpay.key_secret', '');
        if ($secret === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
        return hash_equals($expected, $signature);
    }

    public static function statusInfo(): array
    {
        $gw = self::activeGateway();
        return [
            'gateway'    => $gw,
            'configured' => self::isConfigured(),
            'message'    => self::isConfigured()
                ? strtoupper($gw) . ' gateway credentials detected and ready for verification.'
                : 'Online payment gateway is disabled. Configure RAZORPAY_* or STRIPE_* in .env / Settings to enable verified online checkout.',
        ];
    }
}
