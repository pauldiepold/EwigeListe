<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Prüft das Token des Turnstile-Widgets bei Cloudflare. Jedes Token gilt nur einmal. Lässt es sich
 * nicht prüfen (Cloudflare nicht erreichbar, Schlüssel fehlt oder falsch), schlägt die Regel fehl.
 */
class Turnstile implements ValidationRule
{
    private const string SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** Fehlercodes, bei denen das Token schuld ist und ein neuer Versuch hilft. */
    private const array TOKEN_ERRORS = ['missing-input-response', 'invalid-input-response', 'timeout-or-duplicate'];

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $errorCodes = $this->verify($value);

        if ($errorCodes === []) {
            return;
        }

        if (array_intersect($errorCodes, self::TOKEN_ERRORS) !== []) {
            $fail('Die Sicherheitsprüfung ist fehlgeschlagen oder abgelaufen. Bitte versuche es noch einmal.');

            return;
        }

        Log::error('Turnstile-Prüfung nicht möglich', ['errorCodes' => $errorCodes]);
        $fail('Die Sicherheitsprüfung ist gerade nicht verfügbar. Versuche es später erneut oder wende dich an die Administration.');
    }

    /**
     * @return list<string> Fehlercodes, leer bei gültigem Token
     */
    private function verify(string $token): array
    {
        $secret = config('services.turnstile.secret');

        if (blank($secret)) {
            return ['missing-input-secret'];
        }

        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(5)->post(self::SITEVERIFY_URL, [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => request()->ip(),
            ]);
        } catch (ConnectionException) {
            return ['connection-failed'];
        }

        if ($response->json('success') === true) {
            return [];
        }

        return $response->json('error-codes') ?: ['http-status-'.$response->status()];
    }
}
