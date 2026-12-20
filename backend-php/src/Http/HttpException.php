<?php

declare(strict_types=1);

namespace CreditLens\Http;

final class HttpException extends \RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        public readonly string|array $detail,
    ) {
        parent::__construct(is_string($detail) ? $detail : json_encode($detail));
    }
}
