<?php

declare(strict_types=1);

namespace CreditLens\Controllers;

use CreditLens\Http\HttpException;
use CreditLens\Http\Request;
use CreditLens\Http\Response;
use CreditLens\Services\AuditService;
use CreditLens\Services\HistoryService;
use CreditLens\Services\ModelBridgeInterface;
use CreditLens\Services\SettingsService;
use CreditLens\Validation\ScoreValidator;

final class ScoreController
{
    public function __construct(
        private readonly ModelBridgeInterface $models,
        private readonly SettingsService $settings,
        private readonly HistoryService $history,
        private readonly AuditService $audit,
    ) {
    }

    public function schema(Request $request): Response
    {
        $variant = ScoreValidator::validateVariant($request->query['variant'] ?? 'standard');
        return Response::json($this->models->schema($variant));
    }

    public function score(Request $request): Response
    {
        $validated = ScoreValidator::validateScoreRequest($request->json());
        $costSettings = $this->settings->currentCostSettings();
        $out = $this->models->score('main', $validated['variant'], $validated['applicant'], $costSettings['threshold']);

        $this->history->recordPredictions(
            $validated['applicant'],
            [$out['data']],
            'single',
            $out['model_meta'],
        );

        return Response::json($out['data']);
    }

    public function compare(Request $request): Response
    {
        $validated = ScoreValidator::validateCompareRequest($request->json());
        $costSettings = $this->settings->currentCostSettings();
        $out = $this->models->compare('main', $validated['applicant'], $costSettings['threshold']);

        $this->history->recordPredictions(
            $validated['applicant'],
            [$out['data']['standard'], $out['data']['thin_file']],
            'compare',
            $out['model_meta'],
        );

        return Response::json($out['data']);
    }

    public function batch(Request $request): Response
    {
        $validated = ScoreValidator::validateBatchRequest($request->json());
        $costSettings = $this->settings->currentCostSettings();

        try {
            $out = $this->models->batch($validated['variant'], $validated['applicants'], $costSettings['threshold']);
        } catch (HttpException $exc) {
            if ($exc->statusCode === 422) {
                $this->audit->record(
                    action: 'batch.scoring.failed',
                    target: 'batch',
                    ipAddress: $request->clientIp,
                    details: [
                        'variant' => $validated['variant'],
                        'applicant_count' => count($validated['applicants']),
                    ],
                );
            }
            throw $exc;
        }

        $results = $out['data']['results'];
        $job = $this->history->createBatchJob(count($results), count($results), 0, 'completed');
        $this->audit->record(
            action: 'batch.scoring.succeeded',
            target: (string) $job['id'],
            ipAddress: $request->clientIp,
            details: [
                'variant' => $validated['variant'],
                'applicant_count' => count($validated['applicants']),
            ],
        );

        foreach ($validated['applicants'] as $index => $applicant) {
            $this->history->recordPredictions(
                $applicant,
                [$results[$index]],
                'batch',
                $out['model_meta'],
                (string) $job['id'],
            );
        }

        return Response::json($out['data']);
    }

    public function predictForm(Request $request): Response
    {
        $validated = ScoreValidator::validateFormScoreRequest($request->json());
        $out = $this->models->score('form', $validated['variant'], $validated['applicant'], 0.5);

        $this->history->recordPredictions(
            $validated['applicant'],
            [$out['data']],
            'single',
            $out['model_meta'],
        );

        return Response::json($out['data']);
    }

    public function compareForm(Request $request): Response
    {
        $validated = ScoreValidator::validateFormCompareRequest($request->json());
        $out = $this->models->compare('form', $validated['applicant'], 0.5);

        $this->history->recordPredictions(
            $validated['applicant'],
            [$out['data']['standard'], $out['data']['thin_file']],
            'compare',
            $out['model_meta'],
        );

        return Response::json($out['data']);
    }
}
