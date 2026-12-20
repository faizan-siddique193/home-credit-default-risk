<?php

declare(strict_types=1);

namespace CreditLens\Services;

use CreditLens\Config;
use CreditLens\Http\HttpException;

final class ModelBridge implements ModelBridgeInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function schema(string $variant): array
    {
        $response = $this->invoke([
            'action' => 'schema',
            'variant' => $variant,
        ]);
        return $response['data'];
    }

    public function score(string $family, string $variant, array $applicant, float $threshold = 0.5): array
    {
        $response = $this->invoke([
            'action' => 'score',
            'family' => $family,
            'variant' => $variant,
            'applicant' => $applicant,
            'threshold' => $threshold,
        ]);
        return [
            'data' => $response['data'],
            'model_meta' => $response['model_meta'],
        ];
    }

    public function compare(string $family, array $applicant, float $threshold = 0.5): array
    {
        $response = $this->invoke([
            'action' => 'compare',
            'family' => $family,
            'applicant' => $applicant,
            'threshold' => $threshold,
        ]);
        return [
            'data' => $response['data'],
            'model_meta' => $response['model_meta'],
        ];
    }

    public function batch(string $variant, array $applicants, float $threshold = 0.5): array
    {
        $response = $this->invoke([
            'action' => 'batch',
            'variant' => $variant,
            'applicants' => $applicants,
            'threshold' => $threshold,
        ]);
        return [
            'data' => $response['data'],
            'model_meta' => $response['model_meta'],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function invoke(array $payload): array
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $cmd = [$this->config->pythonBin, $this->config->mlWorkerPath];
        $process = proc_open($cmd, $descriptors, $pipes, $this->config->projectRoot);
        if (!is_resource($process)) {
            throw new HttpException(503, 'Unable to start ML scoring worker.');
        }

        $input = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        fwrite($pipes[0], $input);
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        if ($exitCode !== 0 || !is_string($stdout) || trim($stdout) === '') {
            throw new HttpException(503, 'ML scoring worker failed: ' . trim((string) $stderr));
        }

        $decoded = json_decode($stdout, true);
        if (!is_array($decoded)) {
            throw new HttpException(503, 'ML scoring worker returned invalid JSON.');
        }
        if (($decoded['ok'] ?? false) !== true) {
            $status = is_int($decoded['status'] ?? null) ? $decoded['status'] : 500;
            $detail = is_string($decoded['detail'] ?? null) ? $decoded['detail'] : 'ML scoring error.';
            throw new HttpException($status, $detail);
        }

        return $decoded;
    }
}
