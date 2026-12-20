<?php

declare(strict_types=1);

namespace CreditLens\Services;

use CreditLens\Storage\JsonStore;

final class HistoryService
{
    public function __construct(private readonly JsonStore $store)
    {
    }

    /**
     * @param array<string, mixed> $applicant
     */
    public static function applicantHash(array $applicant): string
    {
        $sorted = self::recursiveKsort($applicant);
        $canonical = json_encode($sorted, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return hash('sha256', $canonical);
    }

    /**
     * @return array<string, mixed>
     */
    public function createBatchJob(int $totalCount, int $successCount, int $failureCount, string $status = 'completed'): array
    {
        $now = JsonStore::nowUtc();
        $job = [
            'id' => JsonStore::uuid4(),
            'status' => $status,
            'total_count' => $totalCount,
            'success_count' => $successCount,
            'failure_count' => $failureCount,
            'created_at' => $now,
            'completed_at' => $now,
        ];

        $this->store->update('batch_jobs', static function (array $records) use ($job): array {
            $records[] = $job;
            return [$records, null];
        });

        return $job;
    }

    /**
     * @param array<string, mixed> $applicant
     * @param list<array<string, mixed>> $results
     * @param array<string, array<string, mixed>> $modelMeta
     */
    public function recordPredictions(
        array $applicant,
        array $results,
        string $source,
        array $modelMeta,
        ?string $batchJobId = null,
    ): void {
        if ($results === []) {
            throw new \InvalidArgumentException('At least one prediction result is required.');
        }
        if (($source === 'batch') !== ($batchJobId !== null)) {
            throw new \InvalidArgumentException('Batch predictions must reference exactly one batch job.');
        }

        $applicantHash = self::applicantHash($applicant);
        $applicationId = JsonStore::uuid4();
        $now = JsonStore::nowUtc();

        $this->store->update('predictions', static function (array $records) use (
            $results,
            $source,
            $modelMeta,
            $batchJobId,
            $applicantHash,
            $applicationId,
            $now,
        ): array {
            foreach ($results as $result) {
                $variant = (string) $result['variant'];
                $versionLabel = (string) ($modelMeta[$variant]['version_label'] ?? $result['model_version']);
                $records[] = [
                    'id' => JsonStore::uuid4(),
                    'application_id' => $applicationId,
                    'applicant_hash' => $applicantHash,
                    'batch_job_id' => $batchJobId,
                    'source' => $source,
                    'variant' => $variant,
                    'default_probability' => (float) $result['default_probability'],
                    'decision_threshold' => (float) $result['decision_threshold'],
                    'prediction' => (int) $result['prediction'],
                    'version' => $versionLabel,
                    'reasons' => $result['reasons'],
                    'created_at' => $now,
                ];
            }
            return [$records, null];
        });
    }

    /**
     * @return array{items: list<array<string, mixed>>, page: int, page_size: int, total: int, total_pages: int}
     */
    public function listPredictions(
        ?string $query = null,
        ?string $variant = null,
        ?int $prediction = null,
        ?string $source = null,
        ?int $createdFromTs = null,
        ?int $createdToTs = null,
        int $page = 1,
        int $pageSize = 20,
    ): array {
        $normalizedQuery = $query !== null ? strtolower(str_replace('-', '', trim($query))) : '';
        $records = $this->store->read('predictions');

        $filtered = [];
        foreach ($records as $record) {
            if ($normalizedQuery !== '') {
                $idNormalized = strtolower(str_replace('-', '', (string) ($record['id'] ?? '')));
                if (!str_contains($idNormalized, $normalizedQuery)) {
                    continue;
                }
            }
            if ($variant !== null && ($record['variant'] ?? null) !== $variant) {
                continue;
            }
            if ($prediction !== null && (int) ($record['prediction'] ?? -1) !== $prediction) {
                continue;
            }
            if ($source !== null && ($record['source'] ?? null) !== $source) {
                continue;
            }
            if ($createdFromTs !== null || $createdToTs !== null) {
                $createdTs = strtotime((string) ($record['created_at'] ?? ''));
                if ($createdTs === false) {
                    continue;
                }
                if ($createdFromTs !== null && $createdTs < $createdFromTs) {
                    continue;
                }
                if ($createdToTs !== null && $createdTs > $createdToTs) {
                    continue;
                }
            }
            $filtered[] = $record;
        }

        usort($filtered, static function (array $a, array $b): int {
            $cmp = strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
            return $cmp !== 0 ? $cmp : strcmp((string) ($b['id'] ?? ''), (string) ($a['id'] ?? ''));
        });

        $total = count($filtered);
        $offset = ($page - 1) * $pageSize;
        $slice = array_slice($filtered, $offset, $pageSize);

        return [
            'items' => array_map([self::class, 'toItem'], $slice),
            'page' => $page,
            'page_size' => $pageSize,
            'total' => $total,
            'total_pages' => intdiv($total + $pageSize - 1, $pageSize),
        ];
    }

    /**
     * @return ?array<string, mixed>
     */
    public function getPrediction(string $predictionId): ?array
    {
        $target = strtolower($predictionId);
        foreach ($this->store->read('predictions') as $record) {
            if (strtolower((string) ($record['id'] ?? '')) === $target) {
                return self::toDetail($record);
            }
        }
        return null;
    }

    /**
     * @return ?array<string, mixed>
     */
    public function getBatchHistory(string $batchId): ?array
    {
        $target = strtolower($batchId);
        $job = null;
        foreach ($this->store->read('batch_jobs') as $record) {
            if (strtolower((string) ($record['id'] ?? '')) === $target) {
                $job = $record;
                break;
            }
        }
        if ($job === null) {
            return null;
        }

        $predictions = [];
        foreach ($this->store->read('predictions') as $record) {
            if (strtolower((string) ($record['batch_job_id'] ?? '')) === $target) {
                $predictions[] = $record;
            }
        }

        usort($predictions, static function (array $a, array $b): int {
            $cmp = strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? ''));
            return $cmp !== 0 ? $cmp : strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
        });

        return [
            'id' => $job['id'],
            'status' => $job['status'],
            'total_count' => (int) $job['total_count'],
            'success_count' => (int) $job['success_count'],
            'failure_count' => (int) $job['failure_count'],
            'created_at' => $job['created_at'],
            'completed_at' => $job['completed_at'],
            'predictions' => array_map([self::class, 'toDetail'], $predictions),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function toItem(array $record): array
    {
        return [
            'id' => $record['id'],
            'source' => $record['source'],
            'variant' => $record['variant'],
            'default_probability' => (float) $record['default_probability'],
            'decision_threshold' => (float) $record['decision_threshold'],
            'prediction' => (int) $record['prediction'],
            'version' => $record['version'],
            'created_at' => $record['created_at'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function toDetail(array $record): array
    {
        $item = self::toItem($record);
        $item['reasons'] = $record['reasons'] ?? [];
        return $item;
    }

    private static function recursiveKsort(mixed $value): mixed
    {
        if (!is_array($value) || array_is_list($value)) {
            if (is_array($value)) {
                return array_map([self::class, 'recursiveKsort'], $value);
            }
            return $value;
        }
        ksort($value);
        foreach ($value as $k => $v) {
            $value[$k] = self::recursiveKsort($v);
        }
        return $value;
    }
}
