<?php

declare(strict_types=1);

namespace CreditLens;

final class Config
{
    public readonly string $projectRoot;
    public readonly string $phpRoot;
    public readonly string $storageDir;
    public readonly string $pythonBin;
    public readonly string $mlWorkerPath;
    /** @var list<string> */
    public readonly array $corsAllowedOrigins;

    public function __construct(
        ?string $projectRoot = null,
        ?string $storageDir = null,
        ?string $pythonBin = null,
        ?array $corsAllowedOrigins = null,
    ) {
        $this->phpRoot = dirname(__DIR__);
        $this->projectRoot = $projectRoot ?? dirname($this->phpRoot);
        $this->storageDir = $storageDir ?? (getenv('STORAGE_DIR') ?: $this->phpRoot . DIRECTORY_SEPARATOR . 'storage');

        if ($pythonBin !== null) {
            $this->pythonBin = $pythonBin;
        } else {
            $envPython = getenv('PYTHON_BIN');
            if (is_string($envPython) && $envPython !== '') {
                $this->pythonBin = $envPython;
            } else {
                $winVenv = $this->projectRoot . DIRECTORY_SEPARATOR . '.venv' . DIRECTORY_SEPARATOR . 'Scripts' . DIRECTORY_SEPARATOR . 'python.exe';
                $unixVenv = $this->projectRoot . DIRECTORY_SEPARATOR . '.venv' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'python';
                if (is_file($winVenv)) {
                    $this->pythonBin = $winVenv;
                } elseif (is_file($unixVenv)) {
                    $this->pythonBin = $unixVenv;
                } else {
                    $this->pythonBin = PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
                }
            }
        }

        $this->mlWorkerPath = $this->phpRoot . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'ml_worker.py';

        if ($corsAllowedOrigins !== null) {
            $origins = $corsAllowedOrigins;
        } else {
            $raw = getenv('CORS_ALLOWED_ORIGINS');
            if (!is_string($raw) || trim($raw) === '') {
                $raw = 'http://localhost:3000,http://127.0.0.1:3000';
            }
            $origins = array_values(array_filter(
                array_map(
                    static fn (string $o): string => rtrim(trim($o), '/'),
                    explode(',', $raw),
                ),
                static fn (string $o): bool => $o !== '',
            ));
        }

        if (in_array('*', $origins, true)) {
            throw new \RuntimeException('CORS_ALLOWED_ORIGINS must list explicit origins.');
        }

        $this->corsAllowedOrigins = $origins;
    }
}
