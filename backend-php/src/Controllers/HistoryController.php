<?php

declare(strict_types=1);

namespace CreditLens\Controllers;

use CreditLens\Http\HttpException;
use CreditLens\Http\Request;
use CreditLens\Http\Response;
use CreditLens\Services\HistoryService;
use CreditLens\Storage\JsonStore;

final class HistoryController
{
    public function __construct(private readonly HistoryService $history)
    {
    }

    public function listPredictions(Request $request): Response
    {
        $q = $request->query;

        $query = $q['query'] ?? null;
        if ($query !== null && mb_strlen($query) > 64) {
            throw new HttpException(422, 'query must be at most 64 characters.');
        }

        $variant = $q['variant'] ?? null;
        if ($variant !== null && !in_array($variant, ['standard', 'thin_file'], true)) {
            throw new HttpException(422, 'variant must be "standard" or "thin_file".');
        }

        $prediction = null;
        if (isset($q['prediction']) && $q['prediction'] !== '') {
            if (!in_array($q['prediction'], ['0', '1'], true)) {
                throw new HttpException(422, 'prediction must be 0 or 1.');
            }
            $prediction = (int) $q['prediction'];
        }

        $source = $q['source'] ?? null;
        if ($source !== null && !in_array($source, ['single', 'compare', 'batch'], true)) {
            throw new HttpException(422, 'source must be "single", "compare", or "batch".');
        }

        $createdFromTs = self::parseDate($q['created_from'] ?? null, 'created_from');
        $createdToTs = self::parseDate($q['created_to'] ?? null, 'created_to');
        if ($createdFromTs !== null && $createdToTs !== null && $createdFromTs > $createdToTs) {
            throw new HttpException(422, "'created_from' must not be later than 'created_to'.");
        }

        $page = 1;
        if (isset($q['page']) && $q['page'] !== '') {
            if (!ctype_digit($q['page']) || (int) $q['page'] < 1) {
                throw new HttpException(422, 'page must be >= 1.');
            }
            $page = (int) $q['page'];
        }

        $pageSize = 20;
        if (isset($q['page_size']) && $q['page_size'] !== '') {
            if (!ctype_digit($q['page_size']) || (int) $q['page_size'] < 1 || (int) $q['page_size'] > 100) {
                throw new HttpException(422, 'page_size must be between 1 and 100.');
            }
            $pageSize = (int) $q['page_size'];
        }

        return Response::json($this->history->listPredictions(
            query: $query,
            variant: $variant,
            prediction: $prediction,
            source: $source,
            createdFromTs: $createdFromTs,
            createdToTs: $createdToTs,
            page: $page,
            pageSize: $pageSize,
        ));
    }

    public function getPrediction(string $predictionId): Response
    {
        if (!JsonStore::isValidUuid($predictionId)) {
            throw new HttpException(422, 'Invalid prediction_id UUID.');
        }
        $record = $this->history->getPrediction($predictionId);
        if ($record === null) {
            throw new HttpException(404, 'History record not found.');
        }
        return Response::json($record);
    }

    public function getBatchHistory(string $batchId): Response
    {
        if (!JsonStore::isValidUuid($batchId)) {
            throw new HttpException(422, 'Invalid batch_id UUID.');
        }
        $record = $this->history->getBatchHistory($batchId);
        if ($record === null) {
            throw new HttpException(404, 'History record not found.');
        }
        return Response::json($record);
    }

    private static function parseDate(?string $value, string $field): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $ts = strtotime($value);
        if ($ts === false) {
            throw new HttpException(422, "Invalid datetime for {$field}.");
        }
        return $ts;
    }
}
