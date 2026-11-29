<?php

namespace AmirBayan\Auth\Guards;

use AmirBayan\Auth\Contracts\CentralAuthContract;
use AmirBayan\Auth\Exceptions\InvalidTokenException;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use AmirBayan\Auth\Models\CentralUser;

class AmirGuard implements Guard
{
    private ?CentralUser $user = null;
    private bool $resolved = false;
    private ?string $token = null;

    public function __construct(private CentralAuthContract $auth, private Request $request) {}

    public function check(): bool { return $this->user() !== null; }
    public function guest(): bool { return !$this->check(); }
    public function id(): int|string|null { return $this->user()?->getAuthIdentifier(); }
    public function hasUser(): bool { return $this->user !== null; }

    public function user(): ?CentralUser
    {
        if ($this->resolved) return $this->user;
        $this->resolved = true;
        $header = (string) $this->request->header('Authorization', '');
        if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches) !== 1) return null;
        $this->token = trim($matches[1]);
        try {
            $this->user = $this->auth->user($this->token);
        } catch (InvalidTokenException) {
            $this->token = null;
            $this->user = null;
        }
        return $this->user;
    }

    public function validate(array $credentials = []): bool
    {
        $token = $credentials['token'] ?? null;
        if (!is_string($token) || $token === '') return false;
        try { $this->auth->user($token); return true; } catch (InvalidTokenException) { return false; }
    }

    public function setUser(\Illuminate\Contracts\Auth\Authenticatable $user): static
    {
        $this->user = $user;
        $this->resolved = true;
        return $this;
    }

    public function token(): ?string
    {
        $this->user();
        return $this->user ? $this->token : null;
    }
}
