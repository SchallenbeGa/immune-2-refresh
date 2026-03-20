<?php

namespace App\Services;

use App\Domains\Commerce\Models\Order;
use App\Domains\Commerce\Models\Payment;
use App\Domains\Publishing\Models\Website;
use Stripe\Exception\SignatureVerificationException;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Stripe\Webhook;

class StripeService
{
    private Website $website;

    public function __construct(Website $website)
    {
        $this->website = $website;

        if (! $website->stripe_enabled || ! $website->stripe_secret_key) {
            throw new \Exception('Stripe is not configured for this website');
        }

        Stripe::setApiKey($website->stripe_secret_key);
    }

    /**
     * Create a payment intent for checkout
     */
    public function createPaymentIntent(float $amount, string $currency = 'usd', array $metadata = []): PaymentIntent
    {
        return PaymentIntent::create([
            'amount' => (int) ($amount * 100), // Stripe uses cents
            'currency' => $currency,
            'metadata' => $metadata,
            'automatic_payment_methods' => [
                'enabled' => true,
            ],
        ]);
    }

    /**
     * Create a checkout session (redirects to Stripe hosted page)
     */
    public function createCheckoutSession(Order $order, string $successUrl, string $cancelUrl): \Stripe\Checkout\Session
    {
        $lineItems = [];

        foreach ($order->items as $item) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => $order->currency,
                    'product_data' => [
                        'name' => $item['name'] ?? 'Product',
                    ],
                    'unit_amount' => $item['price'] * 100,
                ],
                'quantity' => $item['quantity'],
            ];
        }

        return \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'line_items' => $lineItems,
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata' => [
                'order_id' => (string) $order->id,
                'website_id' => (string) $order->website_id,
            ],
        ]);
    }

    /**
     * Handle Stripe webhook events
     */
    public function handleWebhook(string $payload, string $signature): void
    {
        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $this->website->stripe_webhook_secret
            );
        } catch (SignatureVerificationException $e) {
            throw new \Exception('Invalid webhook signature');
        }

        match ($event->type) {
            'payment_intent.succeeded' => $this->handlePaymentSuccess($event->data->object),
            'payment_intent.payment_failed' => $this->handlePaymentFailed($event->data->object),
            'checkout.session.completed' => $this->handleCheckoutComplete($event->data->object),
            default => null,
        };
    }

    private function handlePaymentSuccess($paymentIntent): void
    {
        Payment::where('stripe_payment_intent_id', $paymentIntent->id)->update([
            'status' => 'succeeded',
        ]);

        // Update related order
        if (
            $order = Order::where('payment_id', function ($query) use ($paymentIntent) {
                $query->select('id')->from('payments')
                    ->where('stripe_payment_intent_id', $paymentIntent->id);
            })->first()
        ) {
            $order->update(['status' => 'processing']);
        }
    }

    private function handlePaymentFailed($paymentIntent): void
    {
        Payment::where('stripe_payment_intent_id', $paymentIntent->id)->update([
            'status' => 'failed',
        ]);
    }

    private function handleCheckoutComplete($session): void
    {
        $orderId = $session->metadata->order_id ?? null;

        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                // Create payment record
                $payment = Payment::create([
                    'user_id' => $order->user_id,
                    'website_id' => $order->website_id,
                    'stripe_payment_intent_id' => $session->payment_intent,
                    'amount' => $session->amount_total / 100,
                    'currency' => $session->currency,
                    'status' => 'succeeded',
                    'metadata' => ['session_id' => $session->id],
                ]);

                $order->update([
                    'payment_id' => $payment->id,
                    'status' => 'processing',
                ]);
            }
        }
    }
}
