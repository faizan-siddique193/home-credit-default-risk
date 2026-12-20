<?php

declare(strict_types=1);

namespace CreditLens\Services;

use CreditLens\Storage\JsonStore;

final class SettingsService
{
    public const string COST_SETTINGS_KEY = 'cost_threshold';
    public const float DEFAULT_COST_RATIO = 5.0;
    public const float DEFAULT_THRESHOLD = 0.5;

    public function __construct(private readonly JsonStore $store)
    {
    }

    /**
     * @return array{cost_ratio: float, threshold: float, version: int, updated_by_user_id: null, updated_at: ?string}
     */
    public function currentCostSettings(): array
    {
        $records = $this->store->read('settings');
        $latest = null;
        foreach ($records as $record) {
            if (($record['key'] ?? null) !== self::COST_SETTINGS_KEY) {
                continue;
            }
            if ($latest === null || (int) ($record['version'] ?? 0) > (int) ($latest['version'] ?? 0)) {
                $latest = $record;
            }
        }

        if ($latest === null) {
            return [
                'cost_ratio' => self::DEFAULT_COST_RATIO,
                'threshold' => self::DEFAULT_THRESHOLD,
                'version' => 0,
                'updated_by_user_id' => null,
                'updated_at' => null,
            ];
        }

        $value = $latest['value'] ?? [];
        return [
            'cost_ratio' => (float) ($value['cost_ratio'] ?? self::DEFAULT_COST_RATIO),
            'threshold' => (float) ($value['threshold'] ?? self::DEFAULT_THRESHOLD),
            'version' => (int) $latest['version'],
            'updated_by_user_id' => null,
            'updated_at' => is_string($latest['created_at'] ?? null) ? $latest['created_at'] : null,
        ];
    }

    /**
     * @param array{cost_ratio: float, threshold: float} $values
     * @return array{cost_ratio: float, threshold: float, version: int, updated_by_user_id: null, updated_at: string}
     */
    public function saveCostSettings(array $values): array
    {
        return $this->store->update('settings', static function (array $records) use ($values): array {
            $maxVersion = 0;
            foreach ($records as $record) {
                if (($record['key'] ?? null) === self::COST_SETTINGS_KEY) {
                    $maxVersion = max($maxVersion, (int) ($record['version'] ?? 0));
                }
            }
            $version = $maxVersion + 1;
            $now = JsonStore::nowUtc();
            $records[] = [
                'id' => JsonStore::uuid4(),
                'key' => self::COST_SETTINGS_KEY,
                'version' => $version,
                'value' => [
                    'cost_ratio' => (float) $values['cost_ratio'],
                    'threshold' => (float) $values['threshold'],
                ],
                'updated_by_user_id' => null,
                'created_at' => $now,
            ];

            $response = [
                'cost_ratio' => (float) $values['cost_ratio'],
                'threshold' => (float) $values['threshold'],
                'version' => $version,
                'updated_by_user_id' => null,
                'updated_at' => $now,
            ];

            return [$records, $response];
        });
    }
}
