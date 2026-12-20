<?php

declare(strict_types=1);

namespace CreditLens\Validation;

use CreditLens\Http\HttpException;

final class SettingsValidator
{
    /**
     * @return array{cost_ratio: float, threshold: float}
     */
    public static function validateCostSettingsUpdate(array $payload): array
    {
        $unexpected = array_diff(array_keys($payload), ['cost_ratio', 'threshold']);
        if ($unexpected !== []) {
            throw new HttpException(422, 'Unexpected fields: ' . implode(', ', $unexpected));
        }

        if (!array_key_exists('cost_ratio', $payload) || is_bool($payload['cost_ratio']) || (!is_int($payload['cost_ratio']) && !is_float($payload['cost_ratio']))) {
            throw new HttpException(422, 'cost_ratio must be a positive finite number.');
        }
        $costRatio = (float) $payload['cost_ratio'];
        if (!is_finite($costRatio) || !($costRatio > 0.0)) {
            throw new HttpException(422, 'cost_ratio must be a positive finite number.');
        }

        if (!array_key_exists('threshold', $payload) || is_bool($payload['threshold']) || (!is_int($payload['threshold']) && !is_float($payload['threshold']))) {
            throw new HttpException(422, 'threshold must be between 0 and 1.');
        }
        $threshold = (float) $payload['threshold'];
        if (!is_finite($threshold) || $threshold < 0.0 || $threshold > 1.0) {
            throw new HttpException(422, 'threshold must be between 0 and 1.');
        }

        return [
            'cost_ratio' => $costRatio,
            'threshold' => $threshold,
        ];
    }
}
