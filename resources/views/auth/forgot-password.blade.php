{{-- resources/views/auth/forgot-password.blade.php : step 1, registered mobile -> OTP by SMS --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password — {{ config('app.name', 'Stable Solar Dekho') }}</title>
    <link rel="stylesheet" href="/assets/css/toastr.min.css">
    @include('auth.partials.otp-card-style')
</head>
<body>
    <div class="otp-card">
        <div class="otp-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
        </div>
        <h1 class="otp-title">Forgot Password?</h1>
        <p class="otp-desc">Enter the mobile number you registered with. We'll send you a 6-digit OTP by SMS.</p>

        <form method="POST" action="{{ route('password.email') }}" style="margin-top:24px;text-align:left;">
            @csrf
            <label class="f-label" for="mobile_number">Registered Mobile Number</label>
            <input class="f-input" id="mobile_number" type="tel" name="mobile_number" inputmode="numeric"
                   maxlength="14" value="{{ old('mobile_number') }}" placeholder="10-digit mobile number" required autofocus>
            @error('mobile_number') <div class="f-error">{{ $message }}</div> @enderror

            <button type="submit" class="btn-verify" style="margin-top:18px;">Send OTP</button>
        </form>

        <a href="{{ route('login') }}" class="back-link">&larr; Back to Login</a>
    </div>

    <script src="/assets/js/jquery-3.7.1.min.js"></script>
    <script src="/assets/js/toastr.min.js"></script>
    <script>
        toastr.options={closeButton:true,progressBar:true,positionClass:'toast-top-right',timeOut:5000};
        @if(Session::has('success')) toastr.success({!! json_encode(Session::get('success')) !!},'Success'); @endif
        @if(Session::has('error')) toastr.error({!! json_encode(Session::get('error')) !!},'Error'); @endif
    </script>
</body>
</html>
