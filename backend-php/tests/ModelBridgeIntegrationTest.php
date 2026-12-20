<?php

declare(strict_types=1);

namespace CreditLens\Tests;

use CreditLens\Config;
use CreditLens\Services\ModelBridge;
use PHPUnit\Framework\TestCase;

final class ModelBridgeIntegrationTest extends TestCase
{
    public function testRealWorkerSchemaAndFormPredict(): void
    {
        $config = new Config(projectRoot: dirname(__DIR__, 2));
        $bridge = new ModelBridge($config);

        $schema = $bridge->schema('standard');
        $this->assertSame('standard', $schema['variant']);
        $this->assertSame(100, $schema['max_batch_size']);
        $this->assertCount(120, $schema['features']);

        $applicant = [
            'AMT_CREDIT' => 250000.0,
            'AMT_GOODS_PRICE' => 225000.0,
            'AMT_INCOME_TOTAL' => 135000.0,
            'DAYS_EMPLOYED' => -1200.0,
            'NAME_EDUCATION_TYPE' => 'Higher education',
            'OCCUPATION_TYPE' => 'Core staff',
            'ORGANIZATION_TYPE' => 'Business Entity Type 3',
            'NAME_HOUSING_TYPE' => 'House / apartment',
            'EXT_SOURCE_1' => 0.62,
            'DAYS_BIRTH' => -12500.0,
            'CODE_GENDER' => 'F',
            'FLAG_OWN_CAR' => 'N',
            'NAME_FAMILY_STATUS' => 'Married',
            'DAYS_ID_PUBLISH' => -1500.0,
        ];

        $compare = $bridge->compare('form', $applicant, 0.5);
        $this->assertArrayHasKey('standard', $compare['data']);
        $this->assertArrayHasKey('thin_file', $compare['data']);
        $this->assertGreaterThanOrEqual(0.0, $compare['data']['standard']['default_probability']);
        $this->assertLessThanOrEqual(1.0, $compare['data']['standard']['default_probability']);
        $this->assertCount(5, $compare['data']['standard']['reasons']);
    }
}
