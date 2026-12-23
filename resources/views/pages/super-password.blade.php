@extends('layouts.app')
@section('title', 'Reset Password')

@push('styles')
<style>
.reset-shell {
    --ink:#182544; --quiet:#596984; --line:#dce4f1; --paper:#fff; --tint:#f3f6ff; --accent:#493bc0;
    color:var(--ink);
}
[data-theme-version="dark"] .reset-shell {
    --ink:#f0f4ff; --quiet:#b4c2dd; --line:#394560; --paper:#182238; --tint:#222f4a; --accent:#bcb4ff;
}
.reset-shell .rp-wrap {padding:clamp(24px,5vh,64px) clamp(12px,3vw,40px);display:grid;justify-items:center}
.reset-shell .rp-panel {width:min(100%,510px);min-width:0;background:var(--paper);border:1px solid var(--line);border-radius:22px;box-shadow:0 14px 46px #23386b12;padding:clamp(20px,3vw,36px);font-size:14px;line-height:1.5}
.rp-panel .rp-head {text-align:center}
.rp-panel .rp-emblem {display:grid;place-items:center;margin:0 auto 14px;background:linear-gradient(140deg,#5144d6,#30309c);color:white;width:60px;height:60px;border-radius:19px;font-size:29px;box-shadow:0 6px 15px #4338ca30}
.rp-panel .rp-role {color:var(--accent);font-weight:700;letter-spacing:.12em;font-size:11px;text-transform:uppercase}
.rp-panel h1 {color:var(--ink);font-weight:700;font-size:clamp(23px,3vw,28px);letter-spacing:-.03em;margin:5px 0 10px}
.rp-panel p {text-align:center;text-wrap:balance;color:var(--quiet);margin:0 auto;max-width:355px;font-size:14px;line-height:1.55}
.rp-panel .rp-mail {display:flex;align-items:center;gap:13px;background:var(--tint);padding:14px 16px;border:1px solid var(--line);border-radius:14px;margin:22px 0;overflow-wrap:anywhere}
.rp-panel .rp-mail i {color:var(--accent);font-size:21px}
.rp-panel small {display:block;color:var(--quiet);font-size:12px;line-height:1.5}
.rp-panel .rp-send {display:flex;align-items:center;justify-content:center;gap:9px;width:100%;min-height:48px;background:linear-gradient(105deg,#5144d6,#3730a3);color:white;border:0;border-radius:12px;font-size:14px;font-weight:600;box-shadow:0 5px 12px #4338ca22;padding:11px}
.rp-panel .rp-send:hover {filter:brightness(1.1)}
.rp-panel .rp-note {display:flex;justify-content:center;align-items:center;gap:7px;margin-top:16px}
.rp-panel label {display:block;color:var(--ink);font-size:13px;font-weight:600;margin-bottom:6px}
.rp-panel .rp-field {position:relative;margin-bottom:16px}
.rp-panel .rp-field input {display:block;width:100%;height:46px;padding:0 46px 0 14px;font-size:16px;border:1px solid var(--line);border-radius:11px;background:var(--paper);color:var(--ink)}
.rp-panel .rp-field input:focus {outline:3px solid #7164e426;border-color:var(--accent)}
.rp-panel .rp-field #otp {letter-spacing:.42em;font-weight:700;font-size:21px;text-align:center;padding:0 0 0 .42em}
.rp-panel .rp-eye {position:absolute;right:2px;top:2px;background:transparent;border:0;width:42px;height:42px;font-size:17px;color:var(--quiet);border-radius:10px}
.rp-panel .rp-resend {display:block;margin:12px auto 0;color:var(--accent);background:transparent;border:none;font-weight:600;padding:6px 12px}
.rp-panel .rp-field small {margin-top:5px}
.rp-panel .rp-compact {display:flex;align-items:center;text-align:left;gap:14px}
.rp-panel .rp-compact .rp-emblem {margin:0;width:48px;height:48px;font-size:23px;border-radius:15px}
.rp-panel .rp-compact h1 {font-size:23px;margin:2px 0 0}
@media(max-width:480px){.reset-shell .rp-wrap{padding:16px 10px}.reset-shell .rp-panel{padding:20px 16px}.rp-panel .rp-mail{margin:16px 0;padding:12px}}
</style>
@endpush

@section('main_content')
<div class="content-body default-height reset-shell">
    <div class="rp-wrap">
        <section class="rp-panel" aria-labelledby="rp-title">
            <div class="rp-head {{ $sent ? 'rp-compact' : '' }}">
                <div class="rp-emblem"><i class="fas fa-shield-alt" aria-hidden="true"></i></div>
                <div>
                    <div class="rp-role">Super Admin</div>
                    <h1 id="rp-title">Reset Password</h1>
                </div>
            </div>
            @if ($deliveryError)
                <div class="alert alert-warning mt-3 mb-0" role="alert">{{ $deliveryError }}</div>
            @else
                @unless ($sent)
                    <p>We’ll send a six-digit code to your account email to verify your identity.</p>
                @endunless
                <div class="rp-mail">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    <div>
                        <small>{{ $sent ? 'Code sent to' : 'Account email' }}</small>
                        <strong>{{ $destination }}</strong>
                    </div>
                </div>
                @if ($sent)
                    <form method="POST" action="{{ route('super-password.update') }}" id="rp-update"
                          data-confirm="Reset your password and sign out? You’ll need your new password to sign back in.">
                        @csrf
                        <label for="otp">Email OTP</label>
                        <div class="rp-field">
                            <input id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus aria-describedby="rp-expiry">
                            <small id="rp-expiry">The latest code expires 5 minutes after it was sent.</small>
                        </div>
                        @foreach (['password' => 'New password', 'password_confirmation' => 'Confirm password'] as $field => $label)
                            <label for="{{ $field }}">{{ $label }}</label>
                            <div class="rp-field">
                                <input type="password" id="{{ $field }}" name="{{ $field }}" autocomplete="new-password" minlength="12" maxlength="72" required @if($field === 'password') aria-describedby="password-help" @endif>
                                <button class="rp-eye" type="button" aria-label="Show {{ strtolower($label) }}" aria-controls="{{ $field }}"><i class="fas fa-eye"></i></button>
                                @if ($field === 'password')
                                    <small id="password-help">Use 12–72 characters, including letters and numbers.</small>
                                @endif
                            </div>
                        @endforeach
                        <button class="btn rp-send" type="submit"><i class="fas fa-lock"></i>Reset password and sign out</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('super-password.send') }}">
                    @csrf
                    <button type="submit" class="btn {{ $sent ? 'rp-resend' : 'rp-send' }}">
                        @if ($sent)
                            Resend OTP
                        @else
                            Send OTP <i class="fas fa-arrow-right"></i>
                        @endif
                    </button>
                </form>
                @unless ($sent)
                    <small class="rp-note"><i class="fas fa-clock"></i>Code expires in 5 minutes</small>
                @endunless
            @endif
            <noscript>{{ $errors->first() ?: session('otp_status') }}</noscript>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('rp-update');
    document.querySelectorAll('.rp-eye').forEach(button => {
        const field = document.getElementById(button.getAttribute('aria-controls'));
        button.addEventListener('click', () => {
            const visible = field.type === 'password';
            field.type = visible ? 'text' : 'password';
            button.querySelector('i').className = visible ? 'fas fa-eye-slash' : 'fas fa-eye';
            button.setAttribute('aria-label', (visible ? 'Hide ' : 'Show ') + field.labels[0].textContent.toLowerCase());
        });
    });
    if (form) {
        const confirm = form.elements.password_confirmation;
        const checkMatch = () => confirm.setCustomValidity(confirm.value && confirm.value !== form.elements.password.value ? 'Passwords do not match.' : '');
        form.addEventListener('input', checkMatch);
    }
    const error = @js($errors->first());
    const sent = @js(session('otp_status'));
    if (!error && !sent) return;
    // Show one dialog instead of duplicating the layout's validation toast.
    window.GTMS_FLASH = [];
    if (!window.Swal) return window.alert(error || sent);
    Swal.fire({
        icon: error ? 'error' : 'success',
        title: error ? 'Please try again' : 'OTP sent',
        text: error || sent,
        confirmButtonText: error ? 'OK' : 'Enter code',
        confirmButtonColor: '#4338ca',
        customClass: { popup: 'gt-swal' }
    }).then(() => form?.elements.otp.focus());
})();
</script>
@endpush
