<?php

declare(strict_types=1);

namespace CreditLens\Controllers;

use CreditLens\Config;
use CreditLens\Http\HttpException;
use CreditLens\Http\Response;

final class ModelInfoController
{
    private string $modelReportPath;
    private string $calibrationReportPath;
    private string $calibrationCurvePath;
    private string $fairnessReportPath;
    private string $fairnessGroupMetricsPath;
    private string $fairnessGapSummaryPath;

    public function __construct(Config $config)
    {
        $root = $config->projectRoot;
        $this->modelReportPath = $root . '/models/v1/metadata.json';
        $this->calibrationReportPath = $root . '/reports/calibration/v1/calibration_metrics.json';
        $this->calibrationCurvePath = $root . '/reports/calibration/v1/calibration_curves.csv';
        $this->fairnessReportPath = $root . '/reports/fairness/v1/fairness_audit_metadata.json';
        $this->fairnessGroupMetricsPath = $root . '/reports/fairness/v1/fairness_group_metrics.csv';
        $this->fairnessGapSummaryPath = $root . '/reports/fairness/v1/fairness_gap_summary.csv';
    }

    public function models(): Response
    {
        $modelMetadata = $this->readJsonObject($this->modelReportPath, 'Model information');
        $calibration = $this->readJsonObject($this->calibrationReportPath, 'Calibration report');
        $this->verifyProvenance($modelMetadata, $calibration, 'Calibration report');

        $modelVariants = $this->requireMapping($modelMetadata, 'variants', 'Model metadata');
        $calibrationVariants = $this->requireMapping($calibration, 'variants', 'Calibration report');

        $variants = [];
        foreach (['standard', 'thin_file'] as $variant) {
            $modelVariant = $this->requireMapping($modelVariants, $variant, 'Model metadata');
            $calibrationVariant = $this->requireMapping($calibrationVariants, $variant, 'Calibration report');
            $metrics = $this->requireMapping($calibrationVariant, 'calibrated_metrics', 'Calibration report');

            $variants[$variant] = [
                'algorithm' => $this->requireText($modelVariant, 'model', 'Model metadata'),
                'training_rows' => $this->requirePositiveInt($modelVariant, 'train_row_count', 'Model metadata'),
                'roc_auc' => $this->requireUnitFloat($metrics, 'roc_auc', 'Calibration report'),
                'pr_auc_average_precision' => $this->requireUnitFloat($metrics, 'pr_auc_average_precision', 'Calibration report'),
                'ks_statistic' => $this->requireUnitFloat($metrics, 'ks_statistic', 'Calibration report'),
                'brier_score' => $this->requireUnitFloat($metrics, 'brier_score', 'Calibration report'),
            ];
        }

        $curveRows = $this->readCsvRows($this->calibrationCurvePath, 'Calibration curves');
        $curvePoints = [];
        foreach ($curveRows as $row) {
            $variant = $this->csvText($row, 'variant', 'Calibration curves');
            $phase = $this->csvText($row, 'phase', 'Calibration curves');
            if (!in_array($variant, ['standard', 'thin_file'], true) || !in_array($phase, ['before', 'after'], true)) {
                throw $this->unavailable('Calibration curves');
            }
            $binIndex = $this->csvInt($row, 'bin_index', 'Calibration curves');
            $count = $this->csvInt($row, 'count', 'Calibration curves');
            if ($binIndex < 0 || $count < 0) {
                throw $this->unavailable('Calibration curves');
            }
            $meanProb = $this->csvFloat($row, 'mean_predicted_probability', 'Calibration curves');
            $obsRate = $this->csvFloat($row, 'observed_default_rate', 'Calibration curves');
            if ($meanProb === null || $obsRate === null || $meanProb < 0 || $meanProb > 1 || $obsRate < 0 || $obsRate > 1) {
                throw $this->unavailable('Calibration curves');
            }
            $curvePoints[] = [
                'variant' => $variant,
                'phase' => $phase,
                'bin_index' => $binIndex,
                'count' => $count,
                'mean_predicted_probability' => $meanProb,
                'observed_default_rate' => $obsRate,
            ];
        }

        $cvSplits = $this->requirePositiveInt($calibration, 'calibration_cv_splits', 'Calibration report');
        if ($cvSplits <= 1) {
            throw $this->unavailable('Model information');
        }

        return Response::json([
            'version' => $this->requireText($modelMetadata, 'version', 'Model metadata'),
            'created_at_utc' => $this->requireText($modelMetadata, 'created_at_utc', 'Model metadata'),
            'dataset' => $this->requireText($modelMetadata, 'source_file', 'Model metadata'),
            'calibration_method' => $this->requireText($calibration, 'calibration_method', 'Calibration report'),
            'calibration_cv_splits' => $cvSplits,
            'calibration_fit_rows' => $this->requirePositiveInt($calibration, 'calibration_fit_rows', 'Calibration report'),
            'holdout_rows' => $this->requirePositiveInt($calibration, 'holdout_rows', 'Calibration report'),
            'variants' => $variants,
            'calibration_curve' => $curvePoints,
        ]);
    }

    public function fairness(): Response
    {
        $report = $this->readJsonObject($this->fairnessReportPath, 'Fairness report');
        $modelMetadata = $this->readJsonObject($this->modelReportPath, 'Model metadata');
        $this->verifyProvenance($modelMetadata, $report, 'Fairness report');

        $groupRows = $this->readCsvRows($this->fairnessGroupMetricsPath, 'Fairness group metrics');
        $groupMetrics = [];
        foreach ($groupRows as $row) {
            $modelVariant = $this->csvText($row, 'model_variant', 'Fairness group metrics');
            $attr = $this->csvText($row, 'sensitive_attribute', 'Fairness group metrics');
            if (!in_array($modelVariant, ['with_sensitive_features', 'without_sensitive_features'], true)) {
                throw $this->unavailable('Fairness group metrics');
            }
            if (!in_array($attr, ['gender', 'age_band'], true)) {
                throw $this->unavailable('Fairness group metrics');
            }

            $groupMetrics[] = [
                'model_variant' => $modelVariant,
                'sensitive_attribute' => $attr,
                'group' => $this->csvText($row, 'group', 'Fairness group metrics'),
                'threshold' => $this->csvUnitFloat($row, 'threshold', 'Fairness group metrics'),
                'applicant_count' => $this->csvNonNegInt($row, 'applicant_count', 'Fairness group metrics'),
                'actual_default_count' => $this->csvNonNegInt($row, 'actual_default_count', 'Fairness group metrics'),
                'actual_nondefault_count' => $this->csvNonNegInt($row, 'actual_nondefault_count', 'Fairness group metrics'),
                'approved_count' => $this->csvNonNegInt($row, 'approved_count', 'Fairness group metrics'),
                'predicted_default_count' => $this->csvNonNegInt($row, 'predicted_default_count', 'Fairness group metrics'),
                'true_positive' => $this->csvNonNegInt($row, 'true_positive', 'Fairness group metrics'),
                'false_positive' => $this->csvNonNegInt($row, 'false_positive', 'Fairness group metrics'),
                'false_negative' => $this->csvNonNegInt($row, 'false_negative', 'Fairness group metrics'),
                'true_negative' => $this->csvNonNegInt($row, 'true_negative', 'Fairness group metrics'),
                'approval_rate' => $this->csvUnitFloat($row, 'approval_rate', 'Fairness group metrics'),
                'tpr' => $this->csvOptionalUnitFloat($row, 'tpr', 'Fairness group metrics'),
                'fpr' => $this->csvOptionalUnitFloat($row, 'fpr', 'Fairness group metrics'),
            ];
        }

        $gapRows = $this->readCsvRows($this->fairnessGapSummaryPath, 'Fairness gap summaries');
        $gapSummaries = [];
        foreach ($gapRows as $row) {
            $excludedText = $this->csvText($row, 'excluded_groups', 'Fairness gap summaries', allowEmpty: true);
            $excluded = json_decode($excludedText, true);
            if (!is_array($excluded) || !array_is_list($excluded)) {
                throw $this->unavailable('Fairness gap summaries');
            }
            foreach ($excluded as $g) {
                if (!is_string($g)) {
                    throw $this->unavailable('Fairness gap summaries');
                }
            }

            $modelVariant = $this->csvText($row, 'model_variant', 'Fairness gap summaries');
            $attr = $this->csvText($row, 'sensitive_attribute', 'Fairness gap summaries');
            $metric = $this->csvText($row, 'metric', 'Fairness gap summaries');
            if (
                !in_array($modelVariant, ['with_sensitive_features', 'without_sensitive_features'], true)
                || !in_array($attr, ['gender', 'age_band'], true)
                || !in_array($metric, ['approval_rate', 'tpr', 'fpr'], true)
            ) {
                throw $this->unavailable('Fairness gap summaries');
            }

            $minGroupSize = $this->csvNonNegInt($row, 'minimum_group_size', 'Fairness gap summaries');
            if ($minGroupSize <= 0) {
                throw $this->unavailable('Fairness gap summaries');
            }

            $gapDiff = $this->csvFloat($row, 'gap_without_minus_with', 'Fairness gap summaries', optional: true);
            if ($gapDiff !== null && ($gapDiff < -1.0 || $gapDiff > 1.0)) {
                throw $this->unavailable('Fairness gap summaries');
            }

            $gapSummaries[] = [
                'model_variant' => $modelVariant,
                'sensitive_attribute' => $attr,
                'metric' => $metric,
                'gap_max_minus_min' => $this->csvUnitFloat($row, 'gap_max_minus_min', 'Fairness gap summaries'),
                'minimum_group' => $this->csvText($row, 'minimum_group', 'Fairness gap summaries'),
                'minimum_rate' => $this->csvUnitFloat($row, 'minimum_rate', 'Fairness gap summaries'),
                'maximum_group' => $this->csvText($row, 'maximum_group', 'Fairness gap summaries'),
                'maximum_rate' => $this->csvUnitFloat($row, 'maximum_rate', 'Fairness gap summaries'),
                'eligible_group_count' => $this->csvNonNegInt($row, 'eligible_group_count', 'Fairness gap summaries'),
                'excluded_groups' => $excluded,
                'minimum_group_size' => $minGroupSize,
                'gap_without_minus_with' => $gapDiff,
            ];
        }

        return Response::json([
            'audited_at_utc' => $this->requireText($report, 'created_at_utc', 'Fairness report'),
            'holdout_row_count' => $this->requirePositiveInt($report, 'holdout_row_count', 'Fairness report'),
            'threshold' => $this->requireUnitFloat($report, 'threshold', 'Fairness report'),
            'threshold_source' => $this->requireText($report, 'threshold_source', 'Fairness report'),
            'minimum_group_size_for_gap' => $this->requirePositiveInt($report, 'minimum_group_size_for_gap', 'Fairness report'),
            'group_metrics' => $groupMetrics,
            'gap_summaries' => $gapSummaries,
            'interpretation_note' => $this->requireText($report, 'interpretation_note', 'Fairness report'),
        ]);
    }

    private function unavailable(string $reportName): HttpException
    {
        return new HttpException(503, "{$reportName} is temporarily unavailable.");
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonObject(string $path, string $reportName): array
    {
        if (!is_file($path)) {
            throw $this->unavailable($reportName);
        }
        $contents = file_get_contents($path);
        if (!is_string($contents)) {
            throw $this->unavailable($reportName);
        }
        $decoded = json_decode($contents, true);
        if (!is_array($decoded) || array_is_list($decoded)) {
            throw $this->unavailable($reportName);
        }
        return $decoded;
    }

    /**
     * @return list<array<string, string>>
     */
    private function readCsvRows(string $path, string $reportName): array
    {
        if (!is_file($path)) {
            throw $this->unavailable($reportName);
        }
        $fp = fopen($path, 'rb');
        if ($fp === false) {
            throw $this->unavailable($reportName);
        }
        try {
            $headers = fgetcsv($fp, 0, ',', '"', '');
            if (!is_array($headers) || $headers === []) {
                throw $this->unavailable($reportName);
            }
            $rows = [];
            while (($data = fgetcsv($fp, 0, ',', '"', '')) !== false) {
                if (count($data) !== count($headers)) {
                    throw $this->unavailable($reportName);
                }
                $row = [];
                foreach ($headers as $i => $h) {
                    $row[(string) $h] = (string) $data[$i];
                }
                $rows[] = $row;
            }
            if ($rows === []) {
                throw $this->unavailable($reportName);
            }
            return $rows;
        } finally {
            fclose($fp);
        }
    }

    private function verifyProvenance(array $modelMetadata, array $report, string $reportName): void
    {
        foreach (['source_sha256', 'split_indices_sha256'] as $key) {
            if (!is_string($modelMetadata[$key] ?? null) || ($report[$key] ?? null) !== $modelMetadata[$key]) {
                throw $this->unavailable($reportName);
            }
        }
    }

    private function requireMapping(array $data, string $key, string $reportName): array
    {
        if (!isset($data[$key]) || !is_array($data[$key]) || array_is_list($data[$key])) {
            throw $this->unavailable($reportName);
        }
        return $data[$key];
    }

    private function requireText(array $data, string $key, string $reportName): string
    {
        if (!is_string($data[$key] ?? null) || trim($data[$key]) === '') {
            throw $this->unavailable($reportName);
        }
        return $data[$key];
    }

    private function requirePositiveInt(array $data, string $key, string $reportName): int
    {
        $val = $data[$key] ?? null;
        if (!is_int($val) || $val <= 0) {
            throw $this->unavailable($reportName);
        }
        return $val;
    }

    private function requireUnitFloat(array $data, string $key, string $reportName): float
    {
        $val = $data[$key] ?? null;
        if (is_bool($val) || (!is_int($val) && !is_float($val))) {
            throw $this->unavailable($reportName);
        }
        $num = (float) $val;
        if (!is_finite($num) || $num < 0.0 || $num > 1.0) {
            throw $this->unavailable($reportName);
        }
        return $num;
    }

    private function csvText(array $row, string $key, string $reportName, bool $allowEmpty = false): string
    {
        if (!array_key_exists($key, $row)) {
            throw $this->unavailable($reportName);
        }
        $val = $row[$key];
        if (!$allowEmpty && trim($val) === '') {
            throw $this->unavailable($reportName);
        }
        return $val;
    }

    private function csvInt(array $row, string $key, string $reportName): int
    {
        $val = $this->csvText($row, $key, $reportName);
        if (filter_var($val, FILTER_VALIDATE_INT) === false) {
            throw $this->unavailable($reportName);
        }
        return (int) $val;
    }

    private function csvNonNegInt(array $row, string $key, string $reportName): int
    {
        $num = $this->csvInt($row, $key, $reportName);
        if ($num < 0) {
            throw $this->unavailable($reportName);
        }
        return $num;
    }

    private function csvFloat(array $row, string $key, string $reportName, bool $optional = false): ?float
    {
        $val = $this->csvText($row, $key, $reportName, $optional);
        if ($optional && trim($val) === '') {
            return null;
        }
        if (!is_numeric($val)) {
            throw $this->unavailable($reportName);
        }
        $num = (float) $val;
        if (!is_finite($num)) {
            throw $this->unavailable($reportName);
        }
        return $num;
    }

    private function csvUnitFloat(array $row, string $key, string $reportName): float
    {
        $num = $this->csvFloat($row, $key, $reportName);
        if ($num === null || $num < 0.0 || $num > 1.0) {
            throw $this->unavailable($reportName);
        }
        return $num;
    }

    private function csvOptionalUnitFloat(array $row, string $key, string $reportName): ?float
    {
        $num = $this->csvFloat($row, $key, $reportName, optional: true);
        if ($num !== null && ($num < 0.0 || $num > 1.0)) {
            throw $this->unavailable($reportName);
        }
        return $num;
    }
}
