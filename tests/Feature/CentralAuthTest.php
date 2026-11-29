<?php

namespace AmirBayan\Auth\Tests\Feature;

use AmirBayan\Auth\AuthServiceProvider;
use AmirBayan\Auth\Contracts\CentralAuthContract;
use AmirBayan\Auth\Exceptions\CentralApiException;
use AmirBayan\Auth\Exceptions\InvalidTokenException;
use AmirBayan\Auth\Facades\AmirAuth;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;

class CentralAuthTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [AuthServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('amir-auth.api_url', 'https://core.example.test');
    }

    public function test_valid_token_returns_mapped_central_user(): void
    {
        Http::fake(['core.example.test/*' => Http::response([
            'success' => true,
            'data' => ['id' => 42, 'name' => 'Ada', 'mobile' => '09120000000', 'email' => 'ada@example.test'],
        ])]);

        $user = app(CentralAuthContract::class)->user('secret-token');

        $this->assertSame(42, $user->id);
        $this->assertSame('Ada', $user->name);
        $this->assertSame(42, $user->getAuthIdentifier());
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer secret-token'));
    }

    public function test_401_is_reported_as_invalid_token(): void
    {
        Http::fake(['*' => Http::response([], 401)]);
        $this->expectException(InvalidTokenException::class);
        app(CentralAuthContract::class)->user('bad-token');
    }

    public function test_server_error_is_not_reported_as_invalid_token(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        $this->expectException(CentralApiException::class);
        app(CentralAuthContract::class)->user('secret-token');
    }

    public function test_invalid_json_shape_is_reported_as_central_api_error(): void
    {
        Http::fake(['*' => Http::response('not-json', 200)]);
        $this->expectException(CentralApiException::class);
        app(CentralAuthContract::class)->user('secret-token');
    }

    public function test_connection_timeout_is_reported_as_central_api_error(): void
    {
        Http::fake(fn () => throw new ConnectionException('connection timed out'));
        $this->expectException(CentralApiException::class);
        app(CentralAuthContract::class)->user('secret-token');
    }

    public function test_middleware_rejects_missing_token(): void
    {
        $this->getJson('/private')->assertUnauthorized();
    }

    public function test_middleware_rejects_invalid_token(): void
    {
        Http::fake(['*' => Http::response([], 401)]);
        $this->withHeader('Authorization', 'Bearer invalid-token')
            ->getJson('/private')
            ->assertUnauthorized();
    }

    public function test_middleware_uses_the_amir_guard_for_the_request(): void
    {
        Http::fake(['*' => Http::response(['data' => ['id' => 42, 'name' => 'Ada']])]);
        $this->withHeader('Authorization', 'Bearer valid-token')
            ->getJson('/private')
            ->assertOk()
            ->assertJson(['id' => 42, 'facade_id' => 42]);
    }

    public function test_middleware_returns_service_unavailable_for_central_failure(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        $this->withHeader('Authorization', 'Bearer valid-token')
            ->getJson('/private')
            ->assertServiceUnavailable();
    }

    public function test_authentication_does_not_write_token_to_application_logs(): void
    {
        Log::spy();
        Http::fake(['*' => Http::response(['data' => ['id' => 42]])]);
        $this->withHeader('Authorization', 'Bearer do-not-log-this')
            ->getJson('/private')
            ->assertOk();
        Log::shouldNotHaveReceived('info', ['do-not-log-this']);
        Log::shouldNotHaveReceived('debug', ['do-not-log-this']);
    }

    protected function defineRoutes($router): void
    {
        $router->middleware('auth.amir')->get('/private', fn () => response()->json([
            'id' => auth()->id(),
            'facade_id' => AmirAuth::id(),
        ]));
    }
}
