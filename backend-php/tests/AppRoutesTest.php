<?php

declare(strict_types=1);

namespace CreditLens\Tests;

use CreditLens\App;
use CreditLens\Config;
use CreditLens\Http\Request;
use CreditLens\Storage\JsonStore;
use PHPUnit\Framework\TestCase;

final class AppRoutesTest extends TestCase
{
    private string $storageDir;
    private App $app;
    private FakeModelBridge $bridge;

    protected function setUp(): void
    {
        $this->storageDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'creditlens_php_test_' . bin2hex(random_bytes(6));
        mkdir($this->storageDir, 0775, true);
        $projectRoot = dirname(__DIR__, 2);
        $config = new Config(
            projectRoot: $projectRoot,
            storageDir: $this->storageDir,
            corsAllowedOrigins: ['http://localhost:3000'],
        );
        $this->bridge = new FakeModelBridge();
        $this->app = new App($config, $this->bridge);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->storageDir)) {
            foreach (glob($this->storageDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->storageDir);
        }
    }

    public function testHealthAndCors(): void
    {
        $req = new Request('GET', '/health', [], ['origin' => 'http://localhost:3000'], '');
        $res = $this->app->handle($req);
        $cors = $this->app->corsHeaders($req);

        $this->assertSame(200, $res->statusCode);
        $this->assertSame(['status' => 'ok', 'service' => 'creditlens-api'], $res->body);
        $this->assertSame('http://localhost:3000', $cors['Access-Control-Allow-Origin']);
    }

    public function testModelInfoFairnessAndThresholdAnalysis(): void
    {
        $models = $this->app->handle(new Request('GET', '/models', [], [], ''));
        $this->assertSame(200, $models->statusCode);
        $this->assertArrayHasKey('standard', $models->body['variants']);
        $this->assertArrayHasKey('thin_file', $models->body['variants']);
        $this->assertNotEmpty($models->body['calibration_curve']);

        $fairness = $this->app->handle(new Request('GET', '/fairness', [], [], ''));
        $this->assertSame(200, $fairness->statusCode);
        $this->assertNotEmpty($fairness->body['group_metrics']);
        $this->assertNotEmpty($fairness->body['gap_summaries']);

        $analysis = $this->app->handle(new Request('GET', '/settings/cost/analysis', ['variant' => 'standard'], [], ''));
        $this->assertSame(200, $analysis->statusCode);
        $this->assertSame('standard', $analysis->body['variant']);
        $this->assertCount(99, $analysis->body['points']);
    }

    public function testCostSettingsVersioningAndThresholdPropagation(): void
    {
        $initial = $this->app->handle(new Request('GET', '/settings/cost', [], [], ''));
        $this->assertSame(200, $initial->statusCode);
        $this->assertSame(0, $initial->body['version']);
        $this->assertSame(5.0, $initial->body['cost_ratio']);
        $this->assertSame(0.5, $initial->body['threshold']);

        $bad = $this->app->handle(new Request('PUT', '/settings/cost', [], [], json_encode(['cost_ratio' => -1, 'threshold' => 0.2])));
        $this->assertSame(422, $bad->statusCode);

        $updated = $this->app->handle(new Request('PUT', '/settings/cost', [], [], json_encode(['cost_ratio' => 10, 'threshold' => 0.2])));
        $this->assertSame(200, $updated->statusCode);
        $this->assertSame(1, $updated->body['version']);
        $this->assertSame(0.2, $updated->body['threshold']);

        $scored = $this->app->handle(new Request('POST', '/score', [], [], json_encode([
            'variant' => 'standard',
            'applicant' => ['AMT_CREDIT' => 100000],
        ])));
        $this->assertSame(200, $scored->statusCode);
        $this->assertSame(0.2, $scored->body['decision_threshold']);
        $this->assertSame(1, $scored->body['prediction']);
    }

    public function testPredictFormValidationAndFixedThreshold(): void
    {
        $invalid = $this->app->handle(new Request('POST', '/predict', [], [], json_encode([
            'variant' => 'standard',
            'applicant' => ['AMT_CREDIT' => -10],
        ])));
        $this->assertSame(422, $invalid->statusCode);

        $validApplicant = [
            'AMT_CREDIT' => 250000,
            'AMT_GOODS_PRICE' => 225000,
            'AMT_INCOME_TOTAL' => 135000,
            'DAYS_EMPLOYED' => -1200,
            'NAME_EDUCATION_TYPE' => 'Higher education',
            'OCCUPATION_TYPE' => 'Core staff',
            'ORGANIZATION_TYPE' => 'Business Entity Type 3',
            'NAME_HOUSING_TYPE' => 'House / apartment',
            'EXT_SOURCE_1' => 0.62,
            'DAYS_BIRTH' => -12500,
            'CODE_GENDER' => 'F',
            'FLAG_OWN_CAR' => 'N',
            'NAME_FAMILY_STATUS' => 'Married',
            'DAYS_ID_PUBLISH' => -1500,
        ];

        $predict = $this->app->handle(new Request('POST', '/predict', [], [], json_encode([
            'variant' => 'standard',
            'applicant' => $validApplicant,
        ])));
        $this->assertSame(200, $predict->statusCode);
        $this->assertSame(0.5, $predict->body['decision_threshold']);

        $compare = $this->app->handle(new Request('POST', '/predict/compare', [], [], json_encode([
            'applicant' => $validApplicant,
        ])));
        $this->assertSame(200, $compare->statusCode);
        $this->assertSame('standard', $compare->body['standard']['variant']);
        $this->assertSame('thin_file', $compare->body['thin_file']['variant']);
    }

    public function testBatchScoringHistoryAndAuditLogs(): void
    {
        $failBatch = $this->app->handle(new Request('POST', '/score/batch', [], [], json_encode([
            'variant' => 'standard',
            'applicants' => [['INVALID_FIELD' => 1]],
        ]), '127.0.0.1'));
        $this->assertSame(422, $failBatch->statusCode);

        $store = new JsonStore($this->storageDir);
        $audits = $store->read('audit_logs');
        $this->assertCount(1, $audits);
        $this->assertSame('batch.scoring.failed', $audits[0]['action']);
        $this->assertEmpty($store->read('predictions'));

        $okBatch = $this->app->handle(new Request('POST', '/score/batch', [], [], json_encode([
            'variant' => 'thin_file',
            'applicants' => [['AMT_CREDIT' => 100000], ['AMT_CREDIT' => 200000]],
        ]), '127.0.0.1'));
        $this->assertSame(200, $okBatch->statusCode);
        $this->assertCount(2, $okBatch->body['results']);

        $history = $this->app->handle(new Request('GET', '/predictions', ['source' => 'batch'], [], ''));
        $this->assertSame(200, $history->statusCode);
        $this->assertSame(2, $history->body['total']);

        $predId = $history->body['items'][0]['id'];
        $detail = $this->app->handle(new Request('GET', "/predictions/{$predId}", [], [], ''));
        $this->assertSame(200, $detail->statusCode);
        $this->assertNotEmpty($detail->body['reasons']);

        $jobs = $store->read('batch_jobs');
        $this->assertCount(1, $jobs);
        $batchDetail = $this->app->handle(new Request('GET', '/batch/' . $jobs[0]['id'], [], [], ''));
        $this->assertSame(200, $batchDetail->statusCode);
        $this->assertCount(2, $batchDetail->body['predictions']);
    }

    public function testHistoryErrorsAndDateValidation(): void
    {
        $badDate = $this->app->handle(new Request('GET', '/predictions', [
            'created_from' => '2026-12-20T12:00:00Z',
            'created_to' => '2026-12-20T10:00:00Z',
        ], [], ''));
        $this->assertSame(422, $badDate->statusCode);

        $badUuid = $this->app->handle(new Request('GET', '/predictions/not-a-uuid', [], [], ''));
        $this->assertSame(422, $badUuid->statusCode);

        $missing = $this->app->handle(new Request('GET', '/predictions/00000000-0000-4000-8000-000000000000', [], [], ''));
        $this->assertSame(404, $missing->statusCode);
    }
}
