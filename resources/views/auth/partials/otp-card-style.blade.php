<style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    body{min-height:100vh;display:flex;align-items:center;justify-content:center;
        background:radial-gradient(900px 500px at 0% 0%,rgba(249,115,22,0.12),transparent 55%),
                   radial-gradient(700px 400px at 100% 100%,rgba(249,115,22,0.07),transparent 50%),
                   linear-gradient(180deg,#0b1117,#0f172a);
        font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;padding:1rem;}
    .otp-card{width:100%;max-width:440px;background:#0f172a;border-radius:12px;border:1px solid rgba(255,255,255,0.08);
        box-shadow:0 24px 60px rgba(0,0,0,0.55);padding:40px 36px;text-align:center;}
    .otp-icon{width:64px;height:64px;margin:0 auto 20px;background:linear-gradient(135deg,#f97316,#ea580c);border-radius:50%;
        display:flex;align-items:center;justify-content:center;}
    .otp-icon svg{width:32px;height:32px;color:#fff;}
    .otp-title{font-size:1.5rem;font-weight:800;color:#f1f5f9;margin-bottom:8px;}
    .otp-desc{font-size:0.88rem;color:#64748b;margin-bottom:6px;line-height:1.5;}
    .otp-email{color:#f97316;font-weight:700;}
    .f-label{display:block;font-size:0.8rem;font-weight:600;color:#94a3b8;margin-bottom:6px;}
    .f-input{width:100%;padding:12px 14px;font-size:0.95rem;color:#f1f5f9;background:rgba(255,255,255,0.05);
        border:1.5px solid rgba(255,255,255,0.12);border-radius:8px;outline:none;transition:border-color .2s,box-shadow .2s;}
    .f-input:focus{border-color:#f97316;box-shadow:0 0 0 3px rgba(249,115,22,0.2);}
    .f-input::placeholder{color:#475569;letter-spacing:normal;font-weight:400;}
    .f-error{color:#f87171;font-size:0.78rem;margin-top:5px;}
    .btn-verify{width:100%;background:linear-gradient(135deg,#f97316,#ea580c);color:#fff;font-weight:800;font-size:0.92rem;
        padding:13px;border:none;border-radius:8px;cursor:pointer;box-shadow:0 8px 24px rgba(249,115,22,0.3);transition:transform .15s,box-shadow .15s;}
    .btn-verify:hover{transform:translateY(-2px);box-shadow:0 12px 32px rgba(249,115,22,0.4);}
    .resend-row{margin-top:20px;font-size:0.83rem;color:#64748b;}
    .resend-row button{background:none;border:none;color:#f97316;font-weight:700;cursor:pointer;text-decoration:underline;font-size:0.83rem;}
    .resend-row button:disabled{color:#475569;cursor:not-allowed;text-decoration:none;}
    .timer{color:#f97316;font-weight:700;font-variant-numeric:tabular-nums;}
    .back-link{display:inline-block;margin-top:16px;font-size:0.82rem;color:#64748b;text-decoration:none;}
    .back-link:hover{color:#94a3b8;}
    @media(max-width:480px){.otp-card{padding:28px 20px;}}
</style>
