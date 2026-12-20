<?php

declare(strict_types=1);

namespace CreditLens\Storage;

final class JsonStore
{
    public function __construct(private readonly string $storageDir, private readonly ?string $owner = null)
    {
        if ($owner !== null && !self::isValidUuid($owner)) {
            throw new \InvalidArgumentException('Invalid owner.');
        }
        if (!is_dir($this->storageDir)) {
            if (!mkdir($this->storageDir, 0775, true) && !is_dir($this->storageDir)) {
                throw new \RuntimeException("Failed to create storage directory: {$this->storageDir}");
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function read(string $collection): array
    {
        $path = $this->pathFor($collection);
        if (!is_file($path)) {
            return [];
        }
        $fp = fopen($path, 'rb');
        if ($fp === false) {
            throw new \RuntimeException("Failed to open storage file: {$path}");
        }
        try {
            if (!flock($fp, LOCK_SH)) {
                throw new \RuntimeException("Failed to lock storage file: {$path}");
            }
            $contents = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        if (!is_string($contents) || trim($contents) === '') {
            return [];
        }
        $decoded = json_decode($contents, true);
        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * @template T
     * @param callable(list<array<string, mixed>>): array{0: list<array<string, mixed>>, 1: T} $mutator
     * @return T
     */
    public function update(string $collection, callable $mutator): mixed
    {
        $path = $this->pathFor($collection);
        $fp = fopen($path, 'c+b');
        if ($fp === false) {
            throw new \RuntimeException("Failed to open storage file: {$path}");
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                throw new \RuntimeException("Failed to lock storage file: {$path}");
            }
            rewind($fp);
            $contents = stream_get_contents($fp);
            $records = [];
            if (is_string($contents) && trim($contents) !== '') {
                $decoded = json_decode($contents, true);
                if (is_array($decoded)) {
                    $records = array_values($decoded);
                }
            }

            [$updated, $result] = $mutator($records);

            ftruncate($fp, 0);
            rewind($fp);
            $encoded = json_encode($updated, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            fwrite($fp, $encoded);
            fflush($fp);
            flock($fp, LOCK_UN);
            return $result;
        } finally {
            fclose($fp);
        }
    }

    public static function uuid4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }

    public static function isValidUuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }

    public static function nowUtc(): string
    {
        return gmdate('Y-m-d\TH:i:s\Z');
    }

    private function pathFor(string $collection): string
    {
        if (!preg_match('/^[a-z0-9_]+$/', $collection)) {
            throw new \InvalidArgumentException("Invalid collection name: {$collection}");
        }
        return $this->storageDir . DIRECTORY_SEPARATOR . ($this->owner ? $this->owner . '_' : '') . $collection . '.json';
    }
}
