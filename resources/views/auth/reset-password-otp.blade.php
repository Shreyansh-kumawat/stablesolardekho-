{{-- resources/views/auth/reset-password-otp.blade.php : step 2, OTP + new password --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password - {{ config('app.name', 'Stable Solar Dekho') }}</title>
    <link rel="stylesheet" href="/assets/css/toastr.min.css">
    @include('auth.partials.otp-card-style')
</head>
<body>
    <div class="otp-card">
        <div class="otp-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
        </div>
        <h1 class="otp-title">Set a New Password</h1>
        <p class="otp-desc">Enter the 6-digit OTP sent by SMS to</p>
        <p class="otp-email">{{ $mobile }}</p>

        <form method="POST" action="{{ route('password.otp.reset') }}" style="margin-top:22px;text-align:left;">
            @csrf
            <label class="f-label" for="otp">OTP</label>
            <input class="f-input" id="otp" type="text" name="otp" inputmode="numeric" maxlength="6"
                   autocomplete="one-time-code" placeholder="6-digit OTP" required autofocus
                   style="letter-spacing:6px;font-weight:700;">
            @error('otp') <div class="f-error">{{ $message }}</div> @enderror

            <label class="f-label" for="password" style="margin-top:14px;">New Password</label>
            <input class="f-input" id="password" type="password" name="password" autocomplete="new-password" placeholder="At least 8 characters" required>
            @error('password') <div class="f-error">{{ $message }}</div> @enderror

            <label class="f-label" for="password_confirmation" style="margin-top:14px;">Confirm New Password</label>
            <input class="f-input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" placeholder="Type the password again" required>

            <button type="submit" class="btn-verify" style="margin-top:20px;">Change Password</button>
        </form>

        <div class="resend-row">
            <span>Didn't receive the code?</span>
            <form method="POST" action="{{ route('password.otp.resend') }}" style="display:inline;">
                @csrf
                <button type="submit" id="resendBtn" disabled>Resend OTP (<span class="timer" id="countdown">60</span>s)</button>
            </form>
        </div>

        <a href="{{ route('password.request') }}" class="back-link">&larr; Use a different number</a>
    </div>

    <script src="/assets/js/jquery-3.7.1.min.js"></script>
    <script src="/assets/js/toastr.min.js"></script>
    <script>
        toastr.options={closeButton:true,progressBar:true,positionClass:'toast-top-right',timeOut:5000};
        @if(Session::has('success')) toastr.success({!! json_encode(Session::get('success')) !!},'Success'); @endif
        @if(Session::has('error')) toastr.error({!! json_encode(Session::get('error')) !!},'Error'); @endif
        document.getElementById('otp').addEventListener('input', function(){ this.value = this.value.replace(/\D/g, ''); });
        (function(){
            var s = 60, el = document.getElementById('countdown'), btn = document.getElementById('resendBtn');
            var t = setInterval(function(){
                s--; el.textContent = s;
                if (s <= 0) { clearInterval(t); btn.disabled = false; btn.textContent = 'Resend OTP'; }
            }, 1000);
        })();
    </script>
</body>
</html>
