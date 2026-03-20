<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SMSService {
    /**
     * Generate and Send OTP to a phone number.
     * For now, uses static OTP 1234 as requested.
     */
    public static function sendOTP(string $phone) {
        // 1. Generate OTP (Actual logic commented for now)
        // $otp = rand(1000, 9999);
        $otp = "1234"; // Static OTP for testing

        // 2. Store in Cache for 5 minutes for verification
        Cache::put("otp_{$phone}", $otp, now()->addMinutes(5));

        // 3. Send SMS via Provider (Placeholder for Twilio/msg91/etc.)
        Log::info("SMS SENT to {$phone}: Your AstroRestro verification code is {$otp}");
        
        /*
        // Example Provider Logic:
        $message = "Your AstroRestro verification code is {$otp}";
        Http::post('https://api.smsprovider.com/send', [
            'to' => $phone,
            'message' => $message,
            'api_key' => env('SMS_API_KEY')
        ]);
        */

        return true;
    }

    /**
     * Verify the provided OTP.
     */
    public static function verifyOTP(string $phone, string $otp): bool {
        $cachedOtp = Cache::get("otp_{$phone}");
        
        if ($cachedOtp && $cachedOtp == $otp) {
            Cache::forget("otp_{$phone}"); // Clear after use
            return true;
        }

        return false;
    }

    /**
     * Send Order Confirmation SMS.
     */
    public static function sendOrderConfirmation(string $phone, string $orderNumber) {
        $message = "Order Confirmed! Your order #{$orderNumber} is being prepared. Track here: " . url("/track/{$orderNumber}");
        Log::info("SMS SENT to {$phone}: {$message}");
        
        // Actual HTTP call to provider goes here in future
    }

    /**
     * Send Reservation Alert SMS.
     */
    public static function sendReservationAlert(string $phone, string $time) {
        $message = "Table Reserved! We're expecting you at {$time}. See you soon!";
        Log::info("SMS SENT to {$phone}: {$message}");
    }
}
