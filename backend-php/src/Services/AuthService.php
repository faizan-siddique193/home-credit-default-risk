<?php

declare(strict_types=1);

namespace CreditLens\Services;

use CreditLens\Http\HttpException;
use CreditLens\Http\Request;
use CreditLens\Http\Response;
use CreditLens\Storage\JsonStore;

final class AuthService
{
    private const TTL = 3600;
    private const COOKIE = 'creditlens_session';

    public function __construct(private readonly JsonStore $store) {}

    private function credentials(Request $request): array
    {
        $data = $request->json();
        $email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
        $password = $data['password'] ?? null;
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !is_string($password) || strlen($password) < 12 || strlen($password) > 72
            || str_contains($password, "\0")) {
            throw new HttpException(422, 'Use a valid email and a password of 12 to 72 bytes.');
        }
        return [$email, $password];
    }

    public function register(Request $request): Response
    {
        [$email, $password] = $this->credentials($request);
        $account = [
            'id' => JsonStore::uuid4(),
            'email' => $email,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
        ];
        $this->store->update('accounts', static function (array $accounts) use ($account): array {
            foreach ($accounts as $existing) {
                if ($existing['email'] === $account['email']) {
                    throw new HttpException(409, 'Account already registered.');
                }
            }
            $accounts[] = $account;
            return [$accounts, null];
        });
        return Response::json(['email' => $email], 201);
    }

    private function cookie(string $token, int $age): array
    {
        $secure = filter_var(getenv('SESSION_COOKIE_SECURE'), FILTER_VALIDATE_BOOLEAN)
            || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        return ['Set-Cookie' => self::COOKIE . "=$token; Path=/; Max-Age=$age; HttpOnly; SameSite=Lax"
            . ($secure ? '; Secure' : '')];
    }

    public function login(Request $request): Response
    {
        [$email, $password] = $this->credentials($request);
        $account = null;
        foreach ($this->store->read('accounts') as $candidate) {
            if ($candidate['email'] === $email) {
                $account = $candidate;
                break;
            }
        }
        if (!$account || !password_verify($password, $account['hash'])) {
            throw new HttpException(401, 'Invalid credentials.');
        }

        $token = bin2hex(random_bytes(32));
        $expires = time() + self::TTL;
        $this->store->update('sessions', static function (array $rows) use ($account, $token, $expires): array {
            $rows = array_values(array_filter($rows, static fn ($s) =>
                $s['expires'] > time() && $s['id'] !== $account['id']));
            $rows[] = ['id' => $account['id'], 'email' => $account['email'],
                'digest' => hash('sha256', $token), 'expires' => $expires];
            return [$rows, null];
        });
        return Response::json(['email' => $email, 'expires' => $expires], 200, $this->cookie($token, self::TTL));
    }

    private function digest(Request $request): ?string
    {
        $pattern = '/(?:^|;\s*)' . self::COOKIE . '=([a-f0-9]{64})(?:;|$)/';
        return preg_match($pattern, $request->header('cookie') ?? '', $matches)
            ? hash('sha256', $matches[1]) : null;
    }

    public function session(Request $request): array
    {
        $digest = $this->digest($request);
        if ($digest !== null) {
            foreach ($this->store->read('sessions') as $session) {
                if ($session['expires'] > time() && hash_equals($session['digest'], $digest)) {
                    unset($session['digest']);
                    return $session;
                }
            }
        }
        throw new HttpException(401, 'Sign in to continue.');
    }

    public function logout(Request $request): Response
    {
        $digest = $this->digest($request);
        $this->store->update('sessions', static function (array $rows) use ($digest): array {
            return [array_values(array_filter($rows, static fn ($s) =>
                $s['expires'] > time() && $s['digest'] !== $digest)), null];
        });
        return new Response(204, null, $this->cookie('', 0));
    }
}
