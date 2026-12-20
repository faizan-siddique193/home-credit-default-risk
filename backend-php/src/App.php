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
use CreditLens\Services\AuthService;
use CreditLens\Services\HistoryService;
use CreditLens\Services\ModelBridge;
use CreditLens\Services\ModelBridgeInterface;
use CreditLens\Services\SettingsService;
use CreditLens\Storage\JsonStore;

final class App
{
    private AuthService $auth;
    private ModelBridgeInterface $bridge;

    public function __construct(
        private readonly Config $config,
        ?ModelBridgeInterface $modelBridge = null,
    ) {
        $this->auth = new AuthService(new JsonStore($config->storageDir));
        $this->bridge = $modelBridge ?? new ModelBridge($config);
    }

    public function handle(Request $request): Response
    {
        if ($request->method === 'OPTIONS') {
            return new Response(204, null);
        }

        try {
            if (in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                if ($request->header('origin') !== null && !$this->corsHeaders($request)) {
                    throw new HttpException(403, 'Origin not allowed.');
                }
                $type = explode(';', $request->header('content-type') ?? '')[0];
                if (strtolower(trim($type)) !== 'application/json') {
                    throw new HttpException(415, 'Use application/json.');
                }
            }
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
            return (new HealthController())->health();
        }
        if ($method === 'GET' && $path === '/models') {
            return (new ModelInfoController($this->config))->models();
        }
        if ($method === 'GET' && $path === '/fairness') {
            return (new ModelInfoController($this->config))->fairness();
        }
        if ($method === 'POST' && $path === '/auth/register') {
            return $this->auth->register($request);
        }
        if ($method === 'POST' && $path === '/auth/login') {
            return $this->auth->login($request);
        }
        if ($method === 'POST' && $path === '/auth/logout') {
            return $this->auth->logout($request);
        }
        $session = $this->auth->session($request);
        if ($method === 'GET' && $path === '/auth/session') {
            return Response::json($session);
        }

        // The server owns the namespace. Never fall back to legacy unowned records.
        $store = new JsonStore($this->config->storageDir, $session['id']);
        $history = new HistoryService($store);
        $settings = new SettingsService($store);
        $scoreController = new ScoreController($this->bridge, $settings, $history, new AuditService($store));
        $historyController = new HistoryController($history);
        $settingsController = new SettingsController($this->config, $settings);
        if ($method === 'GET' && $path === '/score/schema') {
            return $scoreController->schema($request);
        }
        if ($method === 'POST' && $path === '/score') {
            return $scoreController->score($request);
        }
        if ($method === 'POST' && $path === '/score/compare') {
            return $scoreController->compare($request);
        }
        if ($method === 'POST' && $path === '/score/batch') {
            return $scoreController->batch($request);
        }
        if ($method === 'POST' && $path === '/predict') {
            return $scoreController->predictForm($request);
        }
        if ($method === 'POST' && $path === '/predict/compare') {
            return $scoreController->compareForm($request);
        }
        if ($method === 'GET' && $path === '/predictions') {
            return $historyController->listPredictions($request);
        }
        if ($method === 'GET' && preg_match('#^/predictions/([^/]+)$#', $path, $matches) === 1) {
            return $historyController->getPrediction($matches[1]);
        }
        if ($method === 'GET' && preg_match('#^/batch/([^/]+)$#', $path, $matches) === 1) {
            return $historyController->getBatchHistory($matches[1]);
        }
        if ($method === 'GET' && $path === '/settings/cost') {
            return $settingsController->getCostSettings();
        }
        if ($method === 'PUT' && $path === '/settings/cost') {
            return $settingsController->updateCostSettings($request);
        }
        if ($method === 'GET' && $path === '/settings/cost/analysis') {
            return $settingsController->getCostThresholdAnalysis($request);
        }

        throw new HttpException(404, 'Not Found');
    }
}
