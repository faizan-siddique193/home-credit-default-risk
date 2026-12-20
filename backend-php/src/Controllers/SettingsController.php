<?php

declare(strict_types=1);

namespace CreditLens\Controllers;

use CreditLens\Config;
use CreditLens\Http\HttpException;
use CreditLens\Http\Request;
use CreditLens\Http\Response;
use CreditLens\Services\SettingsService;
use CreditLens\Validation\ScoreValidator;
use CreditLens\Validation\SettingsValidator;

final class SettingsController
{
    private string $modelMetadataPath;
    private string $thresholdAnalysisPath;
    private string $thresholdSweepPath;

    public function __construct(
        Config $config,
        private readonly SettingsService $settings,
    ) {
        $root = $config->projectRoot;
        $this->modelMetadataPath = $root . '/models/v1/metadata.json';
        $this->thresholdAnalysisPath = $root . '/reports/threshold_analysis/v1/threshold_analysis.json';
        $this->thresholdSweepPath = $root . '/reports/threshold_analysis/v1/threshold_sweep.csv';
    }

    public function getCostSettings(): Response
    {
        return Response::json($this->settings->currentCostSettings());
    }

    public function updateCostSettings(Request $request): Response
    {
        $validated = SettingsValidator::validateCostSettingsUpdate($request->json());
        return Response::json($this->settings->saveCostSettings($validated));
    }

    public function getCostThresholdAnalysis(Request $request): Response
    {
        $variant = ScoreValidator::validateVariant($request->query['variant'] ?? 'standard');

        if (!is_file($this->thresholdAnalysisPath) || !is_file($this->modelMetadataPath) || !is_file($this->thresholdSweepPath)) {
            throw $this->unavailable();
        }

        $metadata = json_decode((string) file_get_contents($this->thresholdAnalysisPath), true);
        $modelMeta = json_decode((string) file_get_contents($this->modelMetadataPath), true);
        if (!is_array($metadata) || !is_array($modelMeta)) {
            throw $this->unavailable();
        }

        foreach (['source_sha256', 'split_indices_sha256'] as $key) {
            if (!is_string($modelMeta[$key] ?? null) || ($metadata[$key] ?? null) !== $modelMeta[$key]) {
                throw $this->unavailable();
            }
        }

        $holdoutRows = $metadata['holdout_rows'] ?? null;
        if (!is_int($holdoutRows) || $holdoutRows <= 0 || ($metadata['holdout_used_only_for_final_evaluation'] ?? null) !== true) {
            throw $this->unavailable();
        }

        $createdAt = $metadata['created_at_utc'] ?? null;
        $costAssumption = $metadata['cost_assumption'] ?? null;
        $thresholdGrid = $metadata['threshold_grid'] ?? null;
        if (!is_string($createdAt) || !is_string($costAssumption) || trim($costAssumption) === '' || !is_array($thresholdGrid) || $thresholdGrid === []) {
            throw $this->unavailable();
        }

        $expectedMap = [];
        foreach ($thresholdGrid as $val) {
            if (is_bool($val) || (!is_int($val) && !is_float($val))) {
                throw $this->unavailable();
            }
            $t = (float) $val;
            if (!is_finite($t) || $t < 0.0 || $t > 1.0) {
                throw $this->unavailable();
            }
            $key = sprintf('%.10f', $t);
            if (isset($expectedMap[$key])) {
                throw $this->unavailable();
            }
            $expectedMap[$key] = $t;
        }

        $pointsByKey = [];
        $fp = fopen($this->thresholdSweepPath, 'rb');
        if ($fp === false) {
            throw $this->unavailable();
        }
        try {
            $headers = fgetcsv($fp, 0, ',', '"', '');
            if (!is_array($headers) || $headers === []) {
                throw $this->unavailable();
            }
            while (($data = fgetcsv($fp, 0, ',', '"', '')) !== false) {
                if (count($data) !== count($headers)) {
                    throw $this->unavailable();
                }
                $row = array_combine($headers, $data);
                if (($row['variant'] ?? null) !== $variant || ($row['cost_profile'] ?? null) !== 'equal_cost') {
                    continue;
                }
                $tRaw = $row['threshold'] ?? '';
                if (!is_numeric($tRaw)) {
                    throw $this->unavailable();
                }
                $t = (float) $tRaw;
                if (!is_finite($t) || $t < 0.0 || $t > 1.0) {
                    throw $this->unavailable();
                }
                $key = sprintf('%.10f', $t);
                if (isset($pointsByKey[$key])) {
                    throw $this->unavailable();
                }

                $tn = $this->nonNegInt($row['tn'] ?? '');
                $fpCount = $this->nonNegInt($row['fp'] ?? '');
                $fn = $this->nonNegInt($row['fn'] ?? '');
                $tp = $this->nonNegInt($row['tp'] ?? '');
                if ($tn + $fpCount + $fn + $tp !== $holdoutRows) {
                    throw $this->unavailable();
                }

                $pointsByKey[$key] = [
                    'threshold' => $t,
                    'tn' => $tn,
                    'fp' => $fpCount,
                    'fn' => $fn,
                    'tp' => $tp,
                ];
            }
        } finally {
            fclose($fp);
        }

        if (count($pointsByKey) !== count($expectedMap) || array_diff_key($expectedMap, $pointsByKey) !== []) {
            throw $this->unavailable();
        }

        $points = array_values($pointsByKey);
        usort($points, static fn (array $a, array $b): int => $a['threshold'] <=> $b['threshold']);

        return Response::json([
            'variant' => $variant,
            'holdout_rows' => $holdoutRows,
            'created_at_utc' => $createdAt,
            'cost_assumption' => $costAssumption,
            'points' => $points,
        ]);
    }

    private function unavailable(): HttpException
    {
        return new HttpException(503, 'Threshold analysis is temporarily unavailable.');
    }

    private function nonNegInt(string $val): int
    {
        if (filter_var($val, FILTER_VALIDATE_INT) === false) {
            throw $this->unavailable();
        }
        $n = (int) $val;
        if ($n < 0) {
            throw $this->unavailable();
        }
        return $n;
    }
}
