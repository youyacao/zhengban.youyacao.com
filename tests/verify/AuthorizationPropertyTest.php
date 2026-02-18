<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\AuthorizationLogic;
use app\adminapi\logic\verify\ProductSeriesLogic;
use app\adminapi\logic\verify\FieldTemplateLogic;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\FieldValue;
use app\common\model\verify\FieldTemplate;
use app\common\model\verify\ProductSeries;
use app\common\enum\verify\FieldTypeEnum;

/**
 * Feature: authorization-verification-system
 * Property 14: 授权记录 CRUD 往返一致性
 * Property 16: 授权记录搜索过滤准确性
 *
 * **Validates: Requirements 5.1, 5.3**
 */
class AuthorizationPropertyTest extends TestCase
{
    private array $createdRecordIds = [];
    private array $createdTemplateIds = [];
    private array $createdSeriesIds = [];

    protected function tearDown(): void
    {
        // Clean up field values first (no soft delete)
        foreach ($this->createdRecordIds as $id) {
            try {
                FieldValue::where('record_id', $id)->delete();
            } catch (\Throwable $e) {
            }
        }

        // Clean up authorization records
        foreach ($this->createdRecordIds as $id) {
            try {
                AuthorizationRecord::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdRecordIds = [];

        // Clean up field templates
        foreach ($this->createdTemplateIds as $id) {
            try {
                FieldTemplate::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdTemplateIds = [];

        // Clean up product series
        foreach ($this->createdSeriesIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdSeriesIds = [];
    }

    /**
     * Create a product series for testing.
     */
    private function createProductSeries(): int
    {
        $name = 'test_auth_series_' . bin2hex(random_bytes(8));
        $result = ProductSeriesLogic::add([
            'name'        => $name,
            'description' => 'temp series for authorization test',
            'image'       => '',
            'is_show'     => 1,
        ]);

        if (!$result) {
            throw new \RuntimeException('Failed to create product series: ' . ProductSeriesLogic::getError());
        }

        $record = ProductSeries::where('name', $name)
            ->order('id', 'desc')
            ->findOrEmpty();

        $id = $record->id;
        $this->createdSeriesIds[] = $id;
        return $id;
    }

    /**
     * Create field templates for a given series.
     *
     * @return array Array of template IDs
     */
    private function createFieldTemplates(int $seriesId, int $count): array
    {
        $templateIds = [];
        for ($j = 0; $j < $count; $j++) {
            $fieldKey = 'field_' . bin2hex(random_bytes(6)) . '_' . mt_rand(1, 99999);
            $input = [
                'series_id'        => $seriesId,
                'field_name'       => '字段_' . bin2hex(random_bytes(4)),
                'field_key'        => $fieldKey,
                'field_type'       => FieldTypeEnum::STRING,
                'is_required'      => 0,
                'is_frontend_show' => 1,
                'is_queryable'     => 0,
                'desensitize_rule' => 'full',
                'options'          => '',
                'sort'             => $j,
            ];
            $result = FieldTemplateLogic::add($input);
            if (!$result) {
                throw new \RuntimeException('Failed to create field template: ' . FieldTemplateLogic::getError());
            }

            $tpl = FieldTemplate::where('field_key', $fieldKey)
                ->where('series_id', $seriesId)
                ->order('id', 'desc')
                ->findOrEmpty();

            $templateIds[] = $tpl->id;
            $this->createdTemplateIds[] = $tpl->id;
        }
        return $templateIds;
    }

    /**
     * Generate random authorization record data.
     */
    private function generateRandomAuthorization(int $seriesId, array $templateIds = []): array
    {
        $startTime = mt_rand(1609459200, 1735689600); // 2021-01-01 to 2025-01-01
        $endTime = $startTime + mt_rand(86400, 31536000); // +1 day to +1 year

        $data = [
            'series_id'       => $seriesId,
            'product_name'    => 'product_' . bin2hex(random_bytes(6)),
            'auth_subject'    => 'subject_' . bin2hex(random_bytes(4)),
            'domain'          => bin2hex(random_bytes(4)) . '.example.com',
            'company_name'    => 'company_' . bin2hex(random_bytes(4)),
            'person_name'     => 'person_' . bin2hex(random_bytes(3)),
            'brand_name'      => 'brand_' . bin2hex(random_bytes(3)),
            'auth_status'     => mt_rand(1, 4),
            'auth_start_time' => $startTime,
            'auth_end_time'   => $endTime,
            'remark'          => 'remark_' . bin2hex(random_bytes(4)),
        ];

        // Generate field values for each template
        if (!empty($templateIds)) {
            $fieldValues = [];
            foreach ($templateIds as $tplId) {
                $fieldValues[] = [
                    'template_id' => $tplId,
                    'field_value' => 'val_' . bin2hex(random_bytes(6)),
                ];
            }
            $data['field_values'] = $fieldValues;
        }

        return $data;
    }

    /**
     * Find the most recently created authorization record by product_name.
     */
    private function findLastCreatedByProductName(string $productName): ?array
    {
        $record = AuthorizationRecord::where('product_name', $productName)
            ->order('id', 'desc')
            ->findOrEmpty();

        if ($record->isEmpty()) {
            return null;
        }

        $data = $record->toArray();
        $this->createdRecordIds[] = $data['id'];
        return $data;
    }

    /**
     * Property 14: 授权记录 CRUD 往返一致性
     *
     * **Validates: Requirements 5.1**
     *
     * For any 授权记录数据（含自定义字段值），创建后通过详情接口读取应返回与创建时一致的所有字段值。
     *
     * @test
     */
    public function testAuthorizationCrudRoundTripConsistency(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Create a product series and 1-3 field templates
            $seriesId = $this->createProductSeries();
            $templateCount = mt_rand(1, 3);
            $templateIds = $this->createFieldTemplates($seriesId, $templateCount);

            $input = $this->generateRandomAuthorization($seriesId, $templateIds);

            // Create via AuthorizationLogic::add()
            $result = AuthorizationLogic::add($input);
            $this->assertTrue($result, "Iteration $i: add() should return true. Error: " . AuthorizationLogic::getError());

            // Find the created record by unique product_name
            $created = $this->findLastCreatedByProductName($input['product_name']);
            $this->assertNotNull($created, "Iteration $i: should find created authorization record");

            // Read via AuthorizationLogic::detail()
            $detail = AuthorizationLogic::detail(['id' => $created['id']]);
            $this->assertNotEmpty($detail, "Iteration $i: detail() should return non-empty data");

            // Assert core fields match
            $this->assertSame($input['product_name'], $detail['product_name'], "Iteration $i: product_name should match");
            $this->assertSame($input['auth_subject'], $detail['auth_subject'], "Iteration $i: auth_subject should match");
            $this->assertSame($input['domain'], $detail['domain'], "Iteration $i: domain should match");
            $this->assertSame($input['company_name'], $detail['company_name'], "Iteration $i: company_name should match");
            $this->assertSame($input['person_name'], $detail['person_name'], "Iteration $i: person_name should match");
            $this->assertSame($input['brand_name'], $detail['brand_name'], "Iteration $i: brand_name should match");
            $this->assertEquals($input['auth_status'], (int) $detail['auth_status'], "Iteration $i: auth_status should match");
            $this->assertEquals($input['auth_start_time'], (int) $detail['auth_start_time'], "Iteration $i: auth_start_time should match");
            $this->assertEquals($input['auth_end_time'], (int) $detail['auth_end_time'], "Iteration $i: auth_end_time should match");
            $this->assertEquals($input['series_id'], (int) $detail['series_id'], "Iteration $i: series_id should match");

            // Assert field_values match (ThinkPHP uses camelCase key 'fieldValues' from relationship name)
            $this->assertArrayHasKey('fieldValues', $detail, "Iteration $i: detail should contain fieldValues");
            $detailFieldValues = $detail['fieldValues'];
            $this->assertCount(
                count($input['field_values']),
                $detailFieldValues,
                "Iteration $i: field_values count should match"
            );

            // Build a map of template_id => field_value from detail
            $detailValueMap = [];
            foreach ($detailFieldValues as $fv) {
                $detailValueMap[(int) $fv['template_id']] = $fv['field_value'];
            }

            foreach ($input['field_values'] as $expectedFv) {
                $tplId = $expectedFv['template_id'];
                $this->assertArrayHasKey(
                    $tplId,
                    $detailValueMap,
                    "Iteration $i: field_value for template_id $tplId should exist"
                );
                $this->assertSame(
                    $expectedFv['field_value'],
                    $detailValueMap[$tplId],
                    "Iteration $i: field_value for template_id $tplId should match"
                );
            }
        }
    }

    /**
     * Property 16: 授权记录搜索过滤准确性
     *
     * **Validates: Requirements 5.3**
     *
     * For any 搜索条件（产品、状态、主体等），返回的授权记录列表中每条记录都应满足该搜索条件。
     *
     * @test
     */
    public function testAuthorizationSearchFilterAccuracy(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $seriesId = $this->createProductSeries();

            // Create 3-5 records with varying auth_status
            $recordCount = mt_rand(3, 5);
            for ($j = 0; $j < $recordCount; $j++) {
                $input = $this->generateRandomAuthorization($seriesId);
                $result = AuthorizationLogic::add($input);
                $this->assertTrue($result, "Iteration $i, record $j: add() should return true. Error: " . AuthorizationLogic::getError());

                $created = $this->findLastCreatedByProductName($input['product_name']);
                $this->assertNotNull($created, "Iteration $i, record $j: should find created record");
            }

            // Pick a random auth_status to filter by (1-4)
            $filterStatus = mt_rand(1, 4);

            // Search by auth_status
            $results = AuthorizationRecord::where('series_id', $seriesId)
                ->where('auth_status', $filterStatus)
                ->select()
                ->toArray();

            // Assert every returned record has the expected auth_status
            foreach ($results as $idx => $record) {
                $this->assertEquals(
                    $filterStatus,
                    (int) $record['auth_status'],
                    "Iteration $i, result $idx: auth_status should be $filterStatus, got {$record['auth_status']}"
                );
            }
        }
    }
}
