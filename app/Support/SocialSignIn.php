<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * "Continue with Google / Telegram" for swimmers. Both use OpenID Connect: the visitor is sent to the
 * provider with a one-time state and PKCE challenge, comes back with a code, and the code is exchanged
 * for an ID token. A provider is only offered once its keys are in .env (see config/services.php).
 */
class SocialSignIn
{
    public const PROVIDERS = [
        'google' => [
            'issuer' => 'https://accounts.google.com',
            'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token' => 'https://oauth2.googleapis.com/token',
            'scope' => 'openid email profile',
            'extra' => ['prompt' => 'select_account'],
        ],
        'telegram' => [
            'issuer' => 'https://oauth.telegram.org',
            'authorize' => 'https://oauth.telegram.org/auth',
            'token' => 'https://oauth.telegram.org/token',
            'scope' => 'openid profile phone',
            'extra' => [],
        ],
    ];

    public static function isReady(string $provider): bool
    {
        return isset(self::PROVIDERS[$provider])
            && filled(config("services.$provider.client_id")) && filled(config("services.$provider.client_secret"));
    }

    /** @return list<string> */
    public static function ready(): array
    {
        return array_values(array_filter(array_keys(self::PROVIDERS), self::isReady(...)));
    }

    /** Where to send the visitor. The state and code verifier wait in their session. */
    public static function authorizeUrl(Request $request, string $provider): string
    {
        $settings = self::PROVIDERS[$provider];
        [$state, $verifier] = [Str::random(40), Str::random(64)];
        $request->session()->put('social_sign_in', ['provider' => $provider, 'state' => $state, 'verifier' => $verifier]);

        return $settings['authorize'].'?'.http_build_query([
            'client_id' => config("services.$provider.client_id"),
            'redirect_uri' => route('customer.callback', $provider),
            'response_type' => 'code',
            'scope' => $settings['scope'],
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            ...$settings['extra'],
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * The signed-in person's details from the provider.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException when anything about the answer is not right
     */
    public static function claims(Request $request, string $provider): array
    {
        $started = $request->session()->pull('social_sign_in');
        $state = $request->query('state');
        if (! is_array($started) || $started['provider'] !== $provider || ! is_string($state) || ! hash_equals($started['state'], $state)) {
            throw new RuntimeException('The sign-in state does not match.');
        }
        $code = $request->query('code');
        if (! is_string($code) || $code === '') {
            throw new RuntimeException('No code was sent back.');
        }

        $clientId = (string) config("services.$provider.client_id");
        $response = Http::asForm()->timeout(10)->withOptions(self::connectionOptions())->withBasicAuth($clientId, (string) config("services.$provider.client_secret"))
            ->post(self::PROVIDERS[$provider]['token'], [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => route('customer.callback', $provider),
                'client_id' => $clientId,
                'code_verifier' => $started['verifier'],
            ])->throw();
        if ($response->json('error')) { // Telegram answers 200 also when it refuses
            throw new RuntimeException("$provider refused the sign-in: ".$response->json('error'));
        }

        return self::readIdToken((string) $response->json('id_token'), self::PROVIDERS[$provider]['issuer'], $clientId);
    }

    /**
     * PHP on Windows (WAMP) comes without a list of trusted certificates, so it uses the one in Windows.
     * The provider's certificate is still checked.
     *
     * @return array<string, mixed>
     */
    public static function connectionOptions(): array
    {
        return PHP_OS_FAMILY === 'Windows' ? ['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]] : [];
    }

    /**
     * The token comes straight from the provider's own address over HTTPS, so its signature does not need
     * checking (OpenID Connect Core 3.1.3.7, point 6). Never use this for a token sent by the browser.
     *
     * @return array<string, mixed>
     */
    private static function readIdToken(string $token, string $issuer, string $clientId): array
    {
        $claims = json_decode(base64_decode(strtr(explode('.', $token)[1] ?? '', '-_', '+/')) ?: '', true);
        $isValid = is_array($claims)
            && ($claims['iss'] ?? null) === $issuer
            && in_array($clientId, array_map(strval(...), (array) ($claims['aud'] ?? [])), true)
            && (int) ($claims['exp'] ?? 0) > now()->timestamp - 60
            && filled($claims['sub'] ?? null);
        if (! $isValid) {
            throw new RuntimeException('The ID token is not valid.');
        }

        return $claims;
    }
}
