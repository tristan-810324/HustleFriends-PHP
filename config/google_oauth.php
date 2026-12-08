<?php
// config/google_oauth.php - Shared helpers for "Sign in with Google" (OAuth 2.0 authorization code flow)
// Needs these keys in .env: GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI

require_once __DIR__ . '/env_loader.php';

const GOOGLE_AUTH_URL     = 'https://accounts.google.com/o/oauth2/v2/auth';
const GOOGLE_TOKEN_URL    = 'https://oauth2.googleapis.com/token';
const GOOGLE_USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

/**
 * Returns the Google OAuth settings, or null when they are not configured yet.
 */
function google_oauth_config(): ?array
{
    $clientId     = trim($_ENV['GOOGLE_CLIENT_ID'] ?? '');
    $clientSecret = trim($_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
    $redirectUri  = trim($_ENV['GOOGLE_REDIRECT_URI'] ?? '');

    if ($clientId === '' || $clientSecret === '' || $redirectUri === '') {
        return null;
    }

    return [
        'client_id'     => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri'  => $redirectUri,
    ];
}

/**
 * Builds the Google consent-screen URL and stores a one-time state token in the session (CSRF protection).
 */
function google_oauth_authorize_url(array $config): string
{
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;

    $query = http_build_query([
        'client_id'     => $config['client_id'],
        'redirect_uri'  => $config['redirect_uri'],
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'prompt'        => 'select_account', // always show the account chooser, like "Sign in with Google"
    ]);

    return GOOGLE_AUTH_URL . '?' . $query;
}

/**
 * Small cURL wrapper. Returns [httpStatus, decodedJsonOrNull].
 */
function google_http(string $method, string $url, array $fields = [], ?string $bearer = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($bearer !== null) {
        $headers[] = 'Authorization: Bearer ' . $bearer;
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($fields);
    }

    curl_setopt_array($ch, $options);
    $body   = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error  = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        error_log('Google OAuth request failed: ' . $error);
        return [0, null];
    }

    return [$status, json_decode($body, true)];
}

/**
 * Exchanges the authorization code for an access token. Returns the access token or null.
 */
function google_exchange_code(string $code, array $config): ?string
{
    [$status, $data] = google_http('POST', GOOGLE_TOKEN_URL, [
        'code'          => $code,
        'client_id'     => $config['client_id'],
        'client_secret' => $config['client_secret'],
        'redirect_uri'  => $config['redirect_uri'],
        'grant_type'    => 'authorization_code',
    ]);

    if ($status !== 200 || empty($data['access_token'])) {
        error_log('Google token exchange failed (HTTP ' . $status . ').');
        return null;
    }

    return $data['access_token'];
}

/**
 * Fetches the signed-in Google profile. Returns the profile array or null.
 */
function google_fetch_profile(string $accessToken): ?array
{
    [$status, $data] = google_http('GET', GOOGLE_USERINFO_URL, [], $accessToken);

    if ($status !== 200 || empty($data['email'])) {
        error_log('Google userinfo request failed (HTTP ' . $status . ').');
        return null;
    }

    return $data;
}
