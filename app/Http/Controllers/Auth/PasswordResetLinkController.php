<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Services\SmsOtp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/**
 * Forgot password by mobile OTP (SMS through SmartPing):
 * 1) enter registered mobile -> 2) enter OTP + new password.
 */
class PasswordResetLinkController extends Controller
{
    private const MAX_TRIES = 5;

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /** Step 1: send the OTP to the registered mobile. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['mobile_number' => ['required', 'string', 'max:20']]);

        $mobile = SmsOtp::normalize($request->mobile_number);
        if (!$mobile) {
            return back()->withInput()->withErrors(['mobile_number' => 'Please enter a valid 10-digit mobile number.']);
        }

        $user = SmsOtp::findUser($mobile);
        if (!$user) {
            return back()->withInput()->withErrors(['mobile_number' => 'No account found with this mobile number. Please check the number or contact support.']);
        }

        if (!$this->sendOtp($mobile)) {
            return back()->withInput()->with('error', 'Could not send the OTP right now. Please try again in a minute.');
        }

        session(['pwreset' => ['mobile' => $mobile, 'user_id' => $user->id, 'tries' => 0]]);

        return redirect()->route('password.otp.form')->with('success', 'OTP sent to ' . SmsOtp::mask($mobile));
    }

    /** Step 2 form. */
    public function showResetForm(): View|RedirectResponse
    {
        if (!session('pwreset')) {
            return redirect()->route('password.request');
        }
        return view('auth.reset-password-otp', ['mobile' => SmsOtp::mask(session('pwreset.mobile'))]);
    }

    /** Step 2: check the OTP and save the new password. */
    public function reset(Request $request): RedirectResponse
    {
        $data = session('pwreset');
        if (!$data) {
            return redirect()->route('password.request')->with('error', 'Session expired. Please try again.');
        }

        $request->validate([
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $record = EmailOtp::where('email', 'reset:' . $data['mobile'])->first();

        if (!$record || $record->isExpired()) {
            $record?->delete();
            return back()->with('error', 'OTP expired. Please request a new one.');
        }

        if (!hash_equals($record->otp, (string) $request->otp)) {
            $data['tries']++;
            if ($data['tries'] >= self::MAX_TRIES) {
                $record->delete();
                session()->forget('pwreset');
                return redirect()->route('password.request')->with('error', 'Too many wrong attempts. Please request a new OTP.');
            }
            session(['pwreset' => $data]);
            return back()->with('error', 'Invalid OTP. Please try again.');
        }

        $user = \App\Models\User::find($data['user_id']);
        if (!$user) {
            session()->forget('pwreset');
            return redirect()->route('password.request')->with('error', 'Account not found.');
        }

        $user->password = Hash::make($request->password);
        $user->save();

        $record->delete();
        session()->forget('pwreset');

        return redirect()->route('login')->with('success', 'Password changed. Please log in with your new password.');
    }

    public function resend(): RedirectResponse
    {
        $data = session('pwreset');
        if (!$data) {
            return redirect()->route('password.request');
        }
        if (!$this->sendOtp($data['mobile'])) {
            return back()->with('error', 'Could not send the OTP right now. Please try again in a minute.');
        }
        $data['tries'] = 0;
        session(['pwreset' => $data]);
        return back()->with('success', 'New OTP sent to ' . SmsOtp::mask($data['mobile']));
    }

    private function sendOtp(string $mobile): bool
    {
        $otp = SmsOtp::generate();
        EmailOtp::where('email', 'reset:' . $mobile)->delete();
        EmailOtp::create(['email' => 'reset:' . $mobile, 'otp' => $otp, 'expires_at' => now()->addMinutes(10)]);
        return SmsOtp::send($mobile, $otp);
    }
}
