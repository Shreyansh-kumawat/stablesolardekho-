<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\SmsOtp;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        // Save the mobile in one format (10 digits) so the unique check and SMS work.
        $request->merge(['mobile_number' => SmsOtp::normalize($request->mobile_number) ?? $request->mobile_number]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'mobile_number' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'mobile_number.required' => 'Please enter your mobile number. The OTP will be sent to it.',
            'mobile_number.regex' => 'Please enter a valid 10-digit mobile number.',
            'email.unique' => 'This email is already registered. Please use a different email or log in.',
        ]);

        if (SmsOtp::findUser($request->mobile_number)) {
            return back()->withInput()->withErrors(['mobile_number' => 'This mobile number is already registered. Please use a different number or log in.']);
        }

        session([
            'reg_data' => [
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'mobile_number' => $request->mobile_number,
            ],
        ]);

        if (!$this->sendOtp($request->mobile_number)) {
            return back()->withInput()->with('error', 'Could not send the OTP right now. Please try again in a minute.');
        }

        return redirect()->route('otp.verify.form')->with('success', 'OTP sent to ' . SmsOtp::mask($request->mobile_number));
    }

    /** Creates a fresh OTP for this mobile (old ones removed) and sends it by SMS. */
    private function sendOtp(string $mobile): bool
    {
        $otp = SmsOtp::generate();
        // email_otps.email holds the identifier the OTP was sent to (here: the mobile number).
        EmailOtp::where('email', $mobile)->delete();
        EmailOtp::create([
            'email' => $mobile,
            'otp' => $otp,
            'expires_at' => now()->addMinutes(10),
        ]);
        return SmsOtp::send($mobile, $otp);
    }

    public function showOtpForm(): View|RedirectResponse
    {
        if (!session('reg_data')) {
            return redirect()->route('register')->with('error', 'Please fill the registration form first.');
        }
        return view('auth.verify-otp');
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate(['otp' => 'required|string|size:6']);

        $regData = session('reg_data');
        if (!$regData || empty($regData['mobile_number'])) {
            return redirect()->route('register')->with('error', 'Session expired. Please register again.');
        }

        $otpRecord = EmailOtp::where('email', $regData['mobile_number'])
            ->where('otp', $request->otp)
            ->first();

        if (!$otpRecord) {
            return back()->with('error', 'Invalid OTP. Please try again.');
        }

        if ($otpRecord->isExpired()) {
            $otpRecord->delete();
            return back()->with('error', 'OTP expired. Please register again.');
        }

        // Defense-in-depth: someone may have registered with the same email/mobile
        // during the OTP window, so re-check before insert to avoid a 500.
        if (User::where('email', $regData['email'])->exists()) {
            $otpRecord->delete();
            session()->forget('reg_data');
            return redirect()->route('register')->with('error', 'This email is already registered. Please log in instead.');
        }
        if (SmsOtp::findUser($regData['mobile_number'])) {
            $otpRecord->delete();
            session()->forget('reg_data');
            return redirect()->route('register')->with('error', 'This mobile number is already registered. Please use a different number or log in.');
        }

        try {
            $user = User::create([
                'name' => $regData['name'],
                'email' => $regData['email'],
                'password' => Hash::make($regData['password']),
                'mobile_number' => $regData['mobile_number'] ?? null,
                'role_id' => 3,
                'email_verified_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::error('Registration failed: ' . $e->getMessage());
            return redirect()->route('register')->with('error', 'Registration failed due to a conflict. Please try again with different details.');
        }

        $otpRecord->delete();
        session()->forget('reg_data');

        $namePart = strtoupper(\Illuminate\Support\Str::substr(preg_replace('/[^a-zA-Z]/', '', $user->name), 0, 4));
        $code = $namePart . rand(1000, 9999);
        while (\App\Models\ReferralCode::where('code', $code)->exists()) {
            $code = $namePart . rand(1000, 9999);
        }
        \App\Models\ReferralCode::create(['user_id' => $user->id, 'code' => $code]);

        event(new Registered($user));
        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }

    public function resendOtp(): RedirectResponse
    {
        $regData = session('reg_data');
        if (!$regData || empty($regData['mobile_number'])) {
            return redirect()->route('register')->with('error', 'Session expired. Please register again.');
        }

        if (!$this->sendOtp($regData['mobile_number'])) {
            return back()->with('error', 'Could not send the OTP right now. Please try again in a minute.');
        }

        return back()->with('success', 'New OTP sent to ' . SmsOtp::mask($regData['mobile_number']));
    }
}
