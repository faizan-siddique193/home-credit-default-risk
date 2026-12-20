<?php

declare(strict_types=1);

namespace CreditLens\Services;

interface ModelBridgeInterface
{
    /** @return array<string, mixed> */
    public function schema(string $variant): array;

    /**
     * @param array<string, mixed> $applicant
     * @return array{data: array<string, mixed>, model_meta: array<string, mixed>}
     */
    public function score(string $family, string $variant, array $applicant, float $threshold = 0.5): array;

    /**
     * @param array<string, mixed> $applicant
     * @return array{data: array<string, mixed>, model_meta: array<string, mixed>}
     */
    public function compare(string $family, array $applicant, float $threshold = 0.5): array;

    /**
     * @param list<array<string, mixed>> $applicants
     * @return array{data: array<string, mixed>, model_meta: array<string, mixed>}
     */
    public function batch(string $variant, array $applicants, float $threshold = 0.5): array;
}
