<?php

declare(strict_types=1);

namespace CreditLens\Tests;

use CreditLens\Http\HttpException;
use CreditLens\Services\ModelBridgeInterface;

final class FakeModelBridge implements ModelBridgeInterface
{
    public array $calls = [];

    public function schema(string $variant): array
    {
        $this->calls[] = ['schema', $variant];
        return [
            'variant' => $variant,
            'features' => ['AMT_CREDIT', 'NAME_EDUCATION_TYPE'],
            'numeric_features' => ['AMT_CREDIT'],
            'categorical_features' => ['NAME_EDUCATION_TYPE'],
            'max_batch_size' => 100,
        ];
    }

    public function score(string $family, string $variant, array $applicant, float $threshold = 0.5): array
    {
        $this->calls[] = ['score', $family, $variant, $threshold];
        if (isset($applicant['INVALID_FIELD'])) {
            throw new HttpException(422, 'Unexpected applicant features: INVALID_FIELD');
        }
        $prob = $variant === 'thin_file' ? 0.35 : 0.25;
        return [
            'data' => [
                'variant' => $variant,
                'model_version' => $family === 'form' ? 'form-v1' : 'v1',
                'default_probability' => $prob,
                'decision_threshold' => $threshold,
                'prediction' => $prob >= $threshold ? 1 : 0,
                'reasons' => [
                    [
                        'feature' => 'AMT_CREDIT',
                        'shap_value' => 0.12,
                        'effect' => 'increases_risk',
                    ],
                ],
            ],
            'model_meta' => [
                $variant => [
                    'version' => $family === 'form' ? 'form-v1' : 'v1',
                    'version_label' => ($family === 'form' ? 'form-v1' : 'v1') . '-abc123def456',
                    'sha256' => str_repeat('a', 64),
                    'artifact_file' => $variant . '.pkl',
                    'model' => 'XGBClassifier',
                ],
            ],
        ];
    }

    public function compare(string $family, array $applicant, float $threshold = 0.5): array
    {
        $this->calls[] = ['compare', $family, $threshold];
        $std = $this->score($family, 'standard', $applicant, $threshold);
        $thin = $this->score($family, 'thin_file', $applicant, $threshold);
        return [
            'data' => [
                'standard' => $std['data'],
                'thin_file' => $thin['data'],
            ],
            'model_meta' => array_merge($std['model_meta'], $thin['model_meta']),
        ];
    }

    public function batch(string $variant, array $applicants, float $threshold = 0.5): array
    {
        $this->calls[] = ['batch', $variant, count($applicants), $threshold];
        $results = [];
        $meta = [];
        foreach ($applicants as $applicant) {
            $one = $this->score('main', $variant, $applicant, $threshold);
            $results[] = $one['data'];
            $meta = $one['model_meta'];
        }
        return [
            'data' => ['results' => $results],
            'model_meta' => $meta,
        ];
    }
}
