<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use App\Models\Order;
use App\Models\PaymentLog;
use Illuminate\Support\Facades\Log;

class RazorpayWebhookController extends Controller
{
    /**
     * Handle incoming Razorpay Webhook requests.
     */
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('X-Razorpay-Signature');
        $secret = config('services.razorpay.webhook_secret');

        if (!$secret) {
            Log::error('Razorpay Webhook Secret not found in config.');
            return response()->json(['status' => 'error', 'message' => 'Config Missing'], 500);
        }

        // Verify Signature
        try {
            $api = new Api(config('services.razorpay.key'), config('services.razorpay.secret'));
            $api->utility->verifyWebhookSignature($payload, $signature, $secret);
        } catch (SignatureVerificationError $e) {
            Log::warning('Razorpay Webhook Signature Verification Failed: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Signature mismatch'], 400);
        }

        $data = json_decode($payload, true);
        $event = $data['event'] ?? null;

        Log::info("Processing Razorpay Webhook Event: {$event}");

        // Only process successful payment events
        if (in_array($event, ['order.paid', 'payment.captured'])) {
            $paymentEntity = $data['payload']['payment']['entity'] ?? null;
            $orderId = $paymentEntity['order_id'] ?? null;
            $paymentId = $paymentEntity['id'] ?? null;

            if ($orderId) {
                $order = Order::where('gateway_order_id', $orderId)->first();

                if ($order) {
                    if ($order->payment_status !== 'paid') {
                        $order->update([
                            'status' => 'confirmed', // Webhook confirms order instantly
                            'payment_status' => 'paid',
                            'gateway_payment_id' => $paymentId,
                            'gateway_response' => json_encode($data['payload'])
                        ]);

                        PaymentLog::create([
                            'order_id' => $order->id,
                            'gateway' => 'razorpay',
                            'event' => $event,
                            'payload' => $data['payload']
                        ]);

                        Log::info("Order #{$order->order_number} marked as PAID via Webhook ({$event})");
                    } else {
                        Log::info("Order #{$order->order_number} already marked as PAID. Skipping.");
                    }
                } else {
                    Log::error("Order with Gateway ID {$orderId} not found during Webhook processing.");
                }
            }
        }

        return response()->json(['status' => 'success'], 200);
    }
}
