<?php

declare(strict_types=1);

namespace CreditLens\Validation;

use CreditLens\Http\HttpException;

final class ScoreValidator
{
    public const int MAX_BATCH_SIZE = 100;

    private const array EDUCATION_TYPES = [
        'Academic degree',
        'Higher education',
        'Incomplete higher',
        'Lower secondary',
        'Secondary / secondary special',
    ];

    private const array OCCUPATION_TYPES = [
        'Accountants',
        'Cleaning staff',
        'Cooking staff',
        'Core staff',
        'Drivers',
        'HR staff',
        'High skill tech staff',
        'IT staff',
        'Laborers',
        'Low-skill Laborers',
        'Managers',
        'Medicine staff',
        'Private service staff',
        'Realty agents',
        'Sales staff',
        'Secretaries',
        'Security staff',
        'Waiters/barmen staff',
    ];

    private const array ORGANIZATION_TYPES = [
        'Advertising', 'Agriculture', 'Bank',
        'Business Entity Type 1', 'Business Entity Type 2', 'Business Entity Type 3',
        'Cleaning', 'Construction', 'Culture', 'Electricity', 'Emergency', 'Government',
        'Hotel', 'Housing',
        'Industry: type 1', 'Industry: type 10', 'Industry: type 11', 'Industry: type 12',
        'Industry: type 13', 'Industry: type 2', 'Industry: type 3', 'Industry: type 4',
        'Industry: type 5', 'Industry: type 6', 'Industry: type 7', 'Industry: type 8',
        'Industry: type 9', 'Insurance', 'Kindergarten', 'Legal Services', 'Medicine',
        'Military', 'Mobile', 'Other', 'Police', 'Postal', 'Realtor', 'Religion',
        'Restaurant', 'School', 'Security', 'Security Ministries', 'Self-employed',
        'Services', 'Telecom',
        'Trade: type 1', 'Trade: type 2', 'Trade: type 3', 'Trade: type 4', 'Trade: type 5',
        'Transport: type 1', 'Transport: type 2', 'Transport: type 3', 'Transport: type 4',
        'University', 'XNA',
    ];

    private const array HOUSING_TYPES = [
        'Co-op apartment',
        'House / apartment',
        'Municipal apartment',
        'Office apartment',
        'Rented apartment',
        'With parents',
    ];

    private const array FAMILY_STATUSES = [
        'Civil marriage',
        'Married',
        'Separated',
        'Single / not married',
        'Unknown',
        'Widow',
    ];

    private const array FORM_FIELDS = [
        'AMT_CREDIT',
        'AMT_GOODS_PRICE',
        'AMT_INCOME_TOTAL',
        'DAYS_EMPLOYED',
        'NAME_EDUCATION_TYPE',
        'OCCUPATION_TYPE',
        'ORGANIZATION_TYPE',
        'NAME_HOUSING_TYPE',
        'EXT_SOURCE_1',
        'DAYS_BIRTH',
        'CODE_GENDER',
        'FLAG_OWN_CAR',
        'NAME_FAMILY_STATUS',
        'DAYS_ID_PUBLISH',
    ];

    public static function validateVariant(mixed $variant): string
    {
        if (!is_string($variant) || !in_array($variant, ['standard', 'thin_file'], true)) {
            throw new HttpException(422, 'variant must be "standard" or "thin_file".');
        }
        return $variant;
    }

    /**
     * @return array{variant: string, applicant: array<string, mixed>}
     */
    public static function validateScoreRequest(array $payload): array
    {
        self::forbidExtraKeys($payload, ['variant', 'applicant'], 'ScoreRequest');
        $variant = array_key_exists('variant', $payload)
            ? self::validateVariant($payload['variant'])
            : 'standard';

        if (!array_key_exists('applicant', $payload) || !is_array($payload['applicant']) || array_is_list($payload['applicant'])) {
            throw new HttpException(422, 'applicant must be a JSON object.');
        }

        return ['variant' => $variant, 'applicant' => $payload['applicant']];
    }

    /**
     * @return array{applicant: array<string, mixed>}
     */
    public static function validateCompareRequest(array $payload): array
    {
        self::forbidExtraKeys($payload, ['applicant'], 'ScoreCompareRequest');
        if (!array_key_exists('applicant', $payload) || !is_array($payload['applicant']) || array_is_list($payload['applicant'])) {
            throw new HttpException(422, 'applicant must be a JSON object.');
        }
        return ['applicant' => $payload['applicant']];
    }

    /**
     * @return array{variant: string, applicants: list<array<string, mixed>>}
     */
    public static function validateBatchRequest(array $payload): array
    {
        self::forbidExtraKeys($payload, ['variant', 'applicants'], 'BatchScoreRequest');
        $variant = array_key_exists('variant', $payload)
            ? self::validateVariant($payload['variant'])
            : 'standard';

        if (!array_key_exists('applicants', $payload) || !is_array($payload['applicants']) || !array_is_list($payload['applicants'])) {
            throw new HttpException(422, 'applicants must be a list.');
        }
        $count = count($payload['applicants']);
        if ($count < 1 || $count > self::MAX_BATCH_SIZE) {
            throw new HttpException(422, sprintf('applicants must contain between 1 and %d items.', self::MAX_BATCH_SIZE));
        }

        $applicants = [];
        foreach ($payload['applicants'] as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new HttpException(422, "applicants[{$index}] must be a JSON object.");
            }
            $applicants[] = $item;
        }

        return ['variant' => $variant, 'applicants' => $applicants];
    }

    /**
     * @return array{variant: string, applicant: array<string, mixed>}
     */
    public static function validateFormScoreRequest(array $payload): array
    {
        self::forbidExtraKeys($payload, ['variant', 'applicant'], 'FormScoreRequest');
        $variant = array_key_exists('variant', $payload)
            ? self::validateVariant($payload['variant'])
            : 'standard';

        if (!array_key_exists('applicant', $payload) || !is_array($payload['applicant']) || array_is_list($payload['applicant'])) {
            throw new HttpException(422, 'applicant must be a JSON object.');
        }

        return [
            'variant' => $variant,
            'applicant' => self::validateFormApplicant($payload['applicant']),
        ];
    }

    /**
     * @return array{applicant: array<string, mixed>}
     */
    public static function validateFormCompareRequest(array $payload): array
    {
        self::forbidExtraKeys($payload, ['applicant'], 'FormCompareRequest');
        if (!array_key_exists('applicant', $payload) || !is_array($payload['applicant']) || array_is_list($payload['applicant'])) {
            throw new HttpException(422, 'applicant must be a JSON object.');
        }

        return [
            'applicant' => self::validateFormApplicant($payload['applicant']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function validateFormApplicant(array $applicant): array
    {
        self::forbidExtraKeys($applicant, self::FORM_FIELDS, 'FormApplicant');

        $out = [];
        $out['AMT_CREDIT'] = self::requireFloat($applicant, 'AMT_CREDIT', gt: 0.0, le: 4_050_000.0);
        $out['AMT_GOODS_PRICE'] = self::requireFloat($applicant, 'AMT_GOODS_PRICE', gt: 0.0);
        $out['AMT_INCOME_TOTAL'] = self::requireFloat($applicant, 'AMT_INCOME_TOTAL', gt: 0.0);
        $out['DAYS_EMPLOYED'] = self::optionalFloat($applicant, 'DAYS_EMPLOYED', ge: -21_915.0, le: 0.0);
        $out['NAME_EDUCATION_TYPE'] = self::requireEnum($applicant, 'NAME_EDUCATION_TYPE', self::EDUCATION_TYPES);
        $out['OCCUPATION_TYPE'] = self::optionalEnum($applicant, 'OCCUPATION_TYPE', self::OCCUPATION_TYPES);
        $out['ORGANIZATION_TYPE'] = self::optionalEnum($applicant, 'ORGANIZATION_TYPE', self::ORGANIZATION_TYPES);
        $out['NAME_HOUSING_TYPE'] = self::optionalEnum($applicant, 'NAME_HOUSING_TYPE', self::HOUSING_TYPES);
        $out['EXT_SOURCE_1'] = self::optionalFloat($applicant, 'EXT_SOURCE_1', ge: 0.0, le: 1.0);
        $out['DAYS_BIRTH'] = self::optionalFloat($applicant, 'DAYS_BIRTH', ge: -36_525.0, le: -6_574.0);
        $out['CODE_GENDER'] = self::optionalEnum($applicant, 'CODE_GENDER', ['F', 'M', 'XNA']);
        $out['FLAG_OWN_CAR'] = self::requireEnum($applicant, 'FLAG_OWN_CAR', ['Y', 'N']);
        $out['NAME_FAMILY_STATUS'] = self::optionalEnum($applicant, 'NAME_FAMILY_STATUS', self::FAMILY_STATUSES);
        $out['DAYS_ID_PUBLISH'] = self::optionalFloat($applicant, 'DAYS_ID_PUBLISH', ge: -7_305.0, le: 0.0);

        return $out;
    }

    /**
     * @param list<string> $allowed
     */
    private static function forbidExtraKeys(array $data, array $allowed, string $context): void
    {
        $unexpected = array_diff(array_keys($data), $allowed);
        if ($unexpected !== []) {
            throw new HttpException(422, sprintf('%s contains unexpected fields: %s', $context, implode(', ', $unexpected)));
        }
    }

    private static function requireFloat(
        array $data,
        string $field,
        ?float $gt = null,
        ?float $ge = null,
        ?float $le = null,
    ): float {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            throw new HttpException(422, "{$field} is required.");
        }
        return self::parseBoundedFloat($data[$field], $field, $gt, $ge, $le);
    }

    private static function optionalFloat(
        array $data,
        string $field,
        ?float $gt = null,
        ?float $ge = null,
        ?float $le = null,
    ): ?float {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        return self::parseBoundedFloat($data[$field], $field, $gt, $ge, $le);
    }

    private static function parseBoundedFloat(
        mixed $value,
        string $field,
        ?float $gt,
        ?float $ge,
        ?float $le,
    ): float {
        if (is_bool($value) || (!is_int($value) && !is_float($value))) {
            throw new HttpException(422, "{$field} must be a number.");
        }
        $num = (float) $value;
        if (!is_finite($num)) {
            throw new HttpException(422, "{$field} must be finite.");
        }
        if ($gt !== null && !($num > $gt)) {
            throw new HttpException(422, "{$field} must be greater than {$gt}.");
        }
        if ($ge !== null && !($num >= $ge)) {
            throw new HttpException(422, "{$field} must be greater than or equal to {$ge}.");
        }
        if ($le !== null && !($num <= $le)) {
            throw new HttpException(422, "{$field} must be less than or equal to {$le}.");
        }
        return $num;
    }

    /**
     * @param list<string> $allowed
     */
    private static function requireEnum(array $data, string $field, array $allowed): string
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            throw new HttpException(422, "{$field} is required.");
        }
        if (!is_string($data[$field]) || !in_array($data[$field], $allowed, true)) {
            throw new HttpException(422, "{$field} has an invalid value.");
        }
        return $data[$field];
    }

    /**
     * @param list<string> $allowed
     */
    private static function optionalEnum(array $data, string $field, array $allowed): ?string
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        if (!is_string($data[$field]) || !in_array($data[$field], $allowed, true)) {
            throw new HttpException(422, "{$field} has an invalid value.");
        }
        return $data[$field];
    }
}
