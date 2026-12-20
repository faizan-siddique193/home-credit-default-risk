<?php

declare(strict_types=1);

namespace CreditLens\Http;

final class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly mixed $body,
        public readonly array $headers = [],
    ) {
    }

    public static function json(mixed $data, int $statusCode = 200, array $headers = []): self
    {
        return new self(
            statusCode: $statusCode,
            body: $data,
            headers: array_merge(['Content-Type' => 'application/json; charset=utf-8'], $headers),
        );
    }

    public function send(array $corsHeaders = []): void
    {
        header('Cache-Control: private, no-store');
        http_response_code($this->statusCode);
        foreach (array_merge($corsHeaders, $this->headers) as $name => $value) {
            header("{$name}: {$value}");
        }
        if ($this->statusCode === 204 || $this->body === null) {
            return;
        }
        if (is_string($this->body) && !str_contains($this->headers['Content-Type'] ?? '', 'application/json')) {
            echo $this->body;
            return;
        }
        echo json_encode($this->body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
