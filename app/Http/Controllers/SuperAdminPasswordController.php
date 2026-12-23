<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;

class SuperAdminPasswordController extends Controller
{
    private function key(Request $request): string
    {
        abort_unless($request->user()->canResetSuperAdminPassword(), 403);

        return 'super-password:'.$request->user()->getKey();
    }

    private function binding(Request $request): string
    {
        return hash('sha256', $request->session()->getId().$request->user()->getAuthPassword().'|'.$request->user()->email);
    }

    private function deliveryError(?string $email): ?string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Update your Super Admin account with a valid email address before requesting a code.';
        }
        if (!filter_var(config('mail.mailers.super_admin.username'), FILTER_VALIDATE_EMAIL)
            || blank(config('mail.mailers.super_admin.password'))) {
            return 'Email verification is unavailable. Configure the outgoing Gmail account first.';
        }

        return null;
    }

    public function show(Request $request)
    {
        $challenge = Cache::get($this->key($request));
        $email = $request->user()->email;
        $deliveryError = $this->deliveryError($email);

        return response()->view('pages.super-password', [
            'deliveryError' => $deliveryError,
            'destination' => !$deliveryError ? Str::mask(Str::before($email, '@'), '*', 2).'@'.Str::after($email, '@') : '',
            'sent' => ($challenge['binding'] ?? null) === $this->binding($request),
        ])->header('Cache-Control', 'no-store, private');
    }

    private function connectedMailer(): Mailer
    {
        $config = config('mail.mailers.super_admin');
        $mailer = Mail::mailer('super_admin');
        // Establish TLS and authenticate before submitting the message even once.
        foreach ([587, 465, 587] as $attempt => $port) {
            if ($attempt > 0) {
                $mailer = Mail::build(array_replace($config, [
                    'port' => $port,
                    'scheme' => $port === 465 ? 'smtps' : 'smtp',
                ]));
            }
            $transport = $mailer->getSymfonyTransport();
            try {
                if ($transport instanceof SmtpTransport) {
                    $transport->start();
                }
                return $mailer;
            } catch (TransportExceptionInterface $e) {
                if (!str_starts_with($e->getMessage(), 'Connection could not be established with host')) {
                    throw $e;
                }
                logger()->warning('GTMS OTP SMTP connection failed', ['port' => $port]);
            }
        }
        throw $e;
    }

    public function send(Request $request)
    {
        $key = $this->key($request);
        $email = $request->user()->email;
        if ($error = $this->deliveryError($email)) {
            return back()->withErrors(['otp' => $error]);
        }

        return Cache::lock($key.':lock', 60)->get(function () use ($request, $key, $email) {
            foreach ([':hour' => 5, ':send' => 1] as $suffix => $limit) {
                if (RateLimiter::tooManyAttempts($key.$suffix, $limit)) {
                    $wait = RateLimiter::availableIn($key.$suffix);
                    return back()->withErrors(['otp' => "Please wait $wait seconds before requesting another code."]);
                }
            }
            RateLimiter::hit($key.':send', 60);
            RateLimiter::hit($key.':hour', 3600);
            $code = (string) random_int(100000, 999999);
            try {
                $this->connectedMailer()->raw(
                    "Your GTMS password reset code is $code. It expires in 5 minutes. Never share this code. If you did not request it, contact your administrator.",
                    fn ($message) => $message->from(config('mail.mailers.super_admin.username'), 'GTMS')
                        ->to($email)->subject('GTMS password reset code')
                );
            } catch (TransportExceptionInterface $e) {
                if (str_starts_with($e->getMessage(), 'Connection could not be established with host')) {
                    return back()->withErrors(['otp' => 'Gmail was unreachable on ports 587 and 465. Check the server network and try again.']);
                }
                return back()->withErrors(['otp' => 'Email delivery failed. Check the Gmail SMTP settings and try again.']);
            }

            Cache::put($key, [
                'hash' => Hash::make($code),
                'binding' => $this->binding($request),
                'remaining' => 5,
                'expires' => now()->addMinutes(5),
            ], 300);

            return to_route('super-password.show')->with('otp_status', 'Code sent. Check your Super Admin email.');
        }) ?: back()->withErrors(['otp' => 'A request is in progress. Please wait.']);
    }

    public function update(Request $request)
    {
        $key = $this->key($request);
        $validator = Validator::make($request->only('otp', 'password', 'password_confirmation'), [
            'otp' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'confirmed', 'max:72', Password::min(12)->letters()->numbers()],
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        return Cache::lock($key.':lock', 60)->get(function () use ($key, $request) {
            $challenge = Cache::get($key);
            if (!$challenge || $challenge['binding'] !== $this->binding($request) || $challenge['expires']->isPast()) {
                return back()->withErrors(['otp' => 'Code expired or unavailable. Request a new code.']);
            }
            if (!Hash::check($request->input('otp'), $challenge['hash'])) {
                if (--$challenge['remaining'] === 0) {
                    Cache::forget($key);
                    return back()->withErrors(['otp' => 'Too many attempts. Request a new code.']);
                }
                Cache::put($key, $challenge, $challenge['expires']);
                return back()->withErrors(['otp' => 'Incorrect code. Check your latest email.']);
            }

            Cache::forget($key);
            $user = $request->user();
            $user->password = Hash::make($request->input('password'));
            $user->setRememberToken(Str::random(60));
            $user->saveOrFail();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/')->with('success', 'Password updated. Sign in with your new password.');
        }) ?: back()->withErrors(['otp' => 'A request is in progress. Please wait.']);
    }
}
