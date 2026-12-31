<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends OTP SMS through SmartPing (VISPL).
 * API: GET {base}/fe/api/v1/send?username&password&unicode&from&to&text&dltContentId
 * Success reply: {"state":"SUBMIT_ACCEPTED","statusCode":200,...}
 */
class SmsOtp
{
    /** "+91 98765-43210" / "09876543210" / "919876543210" -> "9876543210", or null if not a valid Indian mobile. */
    public static function normalize(?string $mobile): ?string
    {
        $d = preg_replace('/\D/', '', (string) $mobile);
        if (strlen($d) === 12 && str_starts_with($d, '91')) $d = substr($d, 2);
        if (strlen($d) === 11 && str_starts_with($d, '0')) $d = substr($d, 1);
        return preg_match('/^[6-9]\d{9}$/', $d) ? $d : null;
    }

    /** Finds a user by mobile, whatever format the number was saved in. */
    public static function findUser(string $mobile10): ?User
    {
        return self::findUsers($mobile10)->first();
    }

    /** All users with this mobile (older accounts may share one), oldest first. */
    public static function findUsers(string $mobile10): Collection
    {
        return User::where('mobile_number', 'like', '%' . substr($mobile10, -5))
            ->orderBy('id')
            ->get()
            ->filter(fn ($u) => self::normalize($u->mobile_number) === $mobile10)
            ->values();
    }

    public static function generate(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /** "9876543210" -> "******3210" for messages on screen. */
    public static function mask(string $mobile10): string
    {
        return str_repeat('*', 6) . substr($mobile10, -4);
    }

    /** Returns true when the gateway accepted the SMS. */
    public static function send(string $mobile10, string $otp): bool
    {
        $cfg = config('services.smartping');

        if (config('services.sms.provider') !== 'smartping') {
            Log::info("OTP for ******" . substr($mobile10, -4) . ": {$otp} (SMS_PROVIDER=log, not sent)");
            return true;
        }

        $text = str_replace('{otp}', $otp, $cfg['otp_text']);

        try {
            $res = Http::timeout(15)->get(rtrim($cfg['base_url'], '/') . '/fe/api/v1/send', [
                'username'     => $cfg['username'],
                'password'     => $cfg['password'],
                'unicode'      => preg_match('/[^\x00-\x7F]/', $text) ? 'true' : 'false',
                'from'         => $cfg['sender'],
                'to'           => '91' . $mobile10,
                'text'         => $text,
                'dltContentId' => $cfg['otp_template_id'],
            ]);
        } catch (\Throwable $e) {
            Log::error('OTP SMS to ******' . substr($mobile10, -4) . ' failed: ' . $e->getMessage());
            return false;
        }

        $j = $res->json();
        $ok = $res->successful()
            && is_array($j)
            && strtoupper((string) ($j['state'] ?? '')) === 'SUBMIT_ACCEPTED';

        if (!$ok) {
            Log::error('OTP SMS to ******' . substr($mobile10, -4) . ' rejected: HTTP ' . $res->status() . ' ' . substr($res->body(), 0, 300));
        }
        return $ok;
    }
}
