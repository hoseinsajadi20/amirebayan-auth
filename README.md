# AmirBayan Auth for Laravel

`amirbayan/auth` connects Laravel applications to the central AmirCore authentication API. It validates the request's Bearer token with AmirCore and exposes the returned central user through Laravel's authentication guard. It does not issue tokens, create local users, or connect to the central database.

## Requirements

- PHP 8.2+
- Laravel 11 or Laravel 12
- A reachable AmirCore API endpoint that validates Bearer tokens

## Install

```bash
composer require amirbayan/auth
```

The service provider is discovered automatically by Laravel. Publish the package config when you want to edit it in the consuming application:

```bash
php artisan vendor:publish --tag=amir-auth-config
```

## Configure AmirCore

Add the central API settings to the application's `.env`:

```dotenv
AMIR_CORE_URL=https://core.amirbayan.com
AMIR_AUTH_USER_ENDPOINT=/api/current-user
AMIR_AUTH_TIMEOUT=5
```

`AMIR_CORE_URL` must be an HTTPS base URL. The endpoint setting must be a relative path, which prevents the Bearer token from being sent to another host. SSL verification is enabled by default. Other settings, including optional response caching and user-field mapping, are in `config/amir-auth.php`.

By default, the API response is expected to contain these values under `data`:

```json
{
  "success": true,
  "data": {
    "id": 125,
    "name": "Test User",
    "mobile": "09123456789",
    "email": "test@example.com"
  }
}
```

Change the `user_fields` dot paths in the published config to match AmirCore's response. An `id` value is required.

## Protect routes

The package registers the `amir` auth driver and the `auth.amir` middleware alias. The middleware selects the Amir guard for the current request after successful authentication:

```php
use Illuminate\Support\Facades\Route;

Route::middleware('auth.amir')->group(function () {
    Route::get('/current-user', function () {
        return response()->json(['user' => auth()->user()]);
    });
});
```

Send the central token with each protected request:

```http
Authorization: Bearer TOKEN
Accept: application/json
```

## Use the guard and facade

Inside routes protected by `auth.amir`, Laravel's standard helpers return the central user:

```php
$user = auth()->user();
$id = auth()->id();
$authenticated = auth()->check();
```

The user implements Laravel's `Authenticatable` contract and provides `id`, `name`, `mobile`, and `email`. It is an in-memory representation; the package does not sync it to the application's `users` table.

The facade is available when a direct package API is useful:

```php
use AmirBayan\Auth\Facades\AmirAuth;

$user = AmirAuth::user();
$id = AmirAuth::id();
$authenticated = AmirAuth::check();
$token = AmirAuth::token(); // Current request only; do not log or return it.
```

## Errors

- Missing or invalid tokens return HTTP `401`.
- Central API connection errors, non-401 error statuses, and malformed responses return HTTP `503` from the package middleware.
- If `AMIR_CORE_URL` is missing or invalid, configure it as an HTTPS URL before using the guard.

The package does not log or persist tokens. Token caching is disabled by default. If enabled, the cache key is derived from a SHA-256 hash of the token and the configured TTL controls how long revoked tokens may continue to be accepted; use a short TTL when enabling it.

## Tests

Install the development dependencies and run PHPUnit:

```bash
composer install
vendor/bin/phpunit
```

HTTP tests should use Laravel's `Http::fake()` and must not call a live AmirCore server.

## Release a version

Follow Semantic Versioning. Update the package version in `composer.json`, prepare and verify the release, then tag and push it to the public GitHub repository. For example:

```bash
git tag v1.0.0
git push origin v1.0.0
```

Consumers install the package with `composer require amirbayan/auth`; no VCS repository declaration is needed in their application when a version is available through Packagist. If installing directly from GitHub before Packagist indexing, the consuming application may need a VCS repository entry.
