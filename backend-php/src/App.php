<?php

declare(strict_types=1);

namespace CreditLens;

use CreditLens\Controllers\HealthController;
use CreditLens\Controllers\HistoryController;
use CreditLens\Controllers\ModelInfoController;
use CreditLens\Controllers\ScoreController;
use CreditLens\Controllers\SettingsController;
use CreditLens\Http\HttpException;
use CreditLens\Http\Request;
use CreditLens\Http\Response;
use CreditLens\Services\AuditService;
use CreditLens\Services\HistoryService;
use CreditLens\Services\ModelBridge;
use CreditLens\Services\ModelBridgeInterface;
use CreditLens\Services\SettingsService;
use CreditLens\Storage\JsonStore;

final class App
{
    private HealthController $healthController;
    private ScoreController $scoreController;
    private HistoryController $historyController;
    private ModelInfoController $modelInfoController;
    private SettingsController $settingsController;

    public function __construct(
        private readonly Config $config,
        ?ModelBridgeInterface $modelBridge = null,
    ) {
        $store = new JsonStore($config->storageDir);
        $settingsService = new SettingsService($store);
        $historyService = new HistoryService($store);
        $auditService = new AuditService($store);
        $bridge = $modelBridge ?? new ModelBridge($config);

        $this->healthController = new HealthController();
        $this->scoreController = new ScoreController($bridge, $settingsService, $historyService, $auditService);
        $this->historyController = new HistoryController($historyService);
        $this->modelInfoController = new ModelInfoController($config);
        $this->settingsController = new SettingsController($config, $settingsService);
    }

    public function handle(Request $request): Response
    {
        if ($request->method === 'OPTIONS') {
            return new Response(204, null);
        }

        try {
            return $this->dispatch($request);
        } catch (HttpException $exc) {
            return Response::json(['detail' => $exc->detail], $exc->statusCode);
        } catch (\Throwable $exc) {
            return Response::json(['detail' => 'Internal server error.'], 500);
        }
    }

    /**
     * @return array<string, string>
     */
    public function corsHeaders(Request $request): array
    {
        $origin = $request->header('origin');
        if ($origin === null) {
            return [];
        }
        $normalized = rtrim(trim($origin), '/');
        if (!in_array($normalized, $this->config->corsAllowedOrigins, true)) {
            return [];
        }
        return [
            'Access-Control-Allow-Origin' => $normalized,
            'Access-Control-Allow-Credentials' => 'true',
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Accept, Authorization, Content-Type, X-API-Key',
            'Vary' => 'Origin',
        ];
    }

    private function dispatch(Request $request): Response
    {
        $method = $request->method;
        $path = $request->path;

        if ($method === 'GET' && $path === '/health') {
            return $this->healthController->health();
        }
        if ($method === 'GET' && $path === '/score/schema') {
            return $this->scoreController->schema($request);
        }
        if ($method === 'POST' && $path === '/score') {
            return $this->scoreController->score($request);
        }
        if ($method === 'POST' && $path === '/score/compare') {
            return $this->scoreController->compare($request);
        }
        if ($method === 'POST' && $path === '/score/batch') {
            return $this->scoreController->batch($request);
        }
        if ($method === 'POST' && $path === '/predict') {
            return $this->scoreController->predictForm($request);
        }
        if ($method === 'POST' && $path === '/predict/compare') {
            return $this->scoreController->compareForm($request);
        }
        if ($method === 'GET' && $path === '/predictions') {
            return $this->historyController->listPredictions($request);
        }
        if ($method === 'GET' && preg_match('#^/predictions/([^/]+)$#', $path, $matches) === 1) {
            return $this->historyController->getPrediction($matches[1]);
        }
        if ($method === 'GET' && preg_match('#^/batch/([^/]+)$#', $path, $matches) === 1) {
            return $this->historyController->getBatchHistory($matches[1]);
        }
        if ($method === 'GET' && $path === '/models') {
            return $this->modelInfoController->models();
        }
        if ($method === 'GET' && $path === '/fairness') {
            return $this->modelInfoController->fairness();
        }
        if ($method === 'GET' && $path === '/settings/cost') {
            return $this->settingsController->getCostSettings();
        }
        if ($method === 'PUT' && $path === '/settings/cost') {
            return $this->settingsController->updateCostSettings($request);
        }
        if ($method === 'GET' && $path === '/settings/cost/analysis') {
            return $this->settingsController->getCostThresholdAnalysis($request);
        }

        throw new HttpException(404, 'Not Found');
    }
}
