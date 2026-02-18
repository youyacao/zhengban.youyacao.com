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
 * Property 17: 授权记录导出导入往返一致性
 *
 * **Validates: Requirements 5.4**
 */
class ImportExportPropertyTest extends TestCase
{
    private array $createdRecordIds = [];
    private array $createdTemplateIds = [];
    private array $createdSeriesIds = [];

    protected function tearDown(): void
    {
        // 先清理字段值（无软删除）
        foreach ($this->createdRecordIds as $id) {
            try {
                FieldValue::where('record_id', $id)->delete();
            } catch (\Throwable $e) {
            }
        }

        // 清理授权记录
        foreach ($this->createdRecordIds as $id) {
            try {
                AuthorizationRecord::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdRecordIds = [];

        // 清理字段模板
        foreach ($this->createdTemplateIds as $id) {
            try {
                FieldTemplate::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdTemplateIds = [];

        // 清理产品系列
        foreach ($this->createdSeriesIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdSeriesIds = [];
    }

    /**
     * 创建测试用产品系列
     */
    private function createProductSeries(): int
    {
        $name = 'test_ie_series_' . bin2hex(random_bytes(8));
        $result = ProductSeriesLogic::add([
            'name'        => $name,
            'description' => '导入导出测试系列',
            'image'       => '',
            'is_show'     => 1,
        ]);

        if (!$result) {
            throw new \RuntimeException('创建产品系列失败: ' . ProductSeriesLogic::getError());
        }

        $record = ProductSeries::where('name', $name)
            ->order('id', 'desc')
            ->findOrEmpty();

        $id = $record->id;
        $this->createdSeriesIds[] = $id;
        return $id;
    }

    /**
     * 创建字段模板
     *
     * @return array 模板ID数组
     */
    private function createFieldTemplates(int $seriesId, int $count): array
    {
        $templateIds = [];
        for ($j = 0; $j < $count; $j++) {
            $fieldKey = 'ie_field_' . bin2hex(random_bytes(6)) . '_' . mt_rand(1, 99999);
            $input = [
                'series_id'        => $seriesId,
                'field_name'       => '导入导出字段_' . bin2hex(random_bytes(4)),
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
                throw new \RuntimeException('创建字段模板失败: ' . FieldTemplateLogic::getError());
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
     * 生成随机授权记录数据
     */
    private function generateRandomAuthorization(int $seriesId, array $templateIds = []): array
    {
        $startTime = mt_rand(1609459200, 1735689600);
        $endTime = $startTime + mt_rand(86400, 31536000);

        $data = [
            'series_id'       => $seriesId,
            'product_name'    => 'ie_product_' . bin2hex(random_bytes(6)),
            'auth_subject'    => 'ie_subject_' . bin2hex(random_bytes(4)),
            'domain'          => bin2hex(random_bytes(4)) . '.ie-test.com',
            'company_name'    => 'ie_company_' . bin2hex(random_bytes(4)),
            'person_name'     => 'ie_person_' . bin2hex(random_bytes(3)),
            'brand_name'      => 'ie_brand_' . bin2hex(random_bytes(3)),
            'auth_status'     => mt_rand(1, 4),
            'auth_start_time' => $startTime,
            'auth_end_time'   => $endTime,
            'remark'          => 'ie_remark_' . bin2hex(random_bytes(4)),
        ];

        // 生成自定义字段值
        if (!empty($templateIds)) {
            $fieldValues = [];
            foreach ($templateIds as $tplId) {
                $fieldValues[] = [
                    'template_id' => $tplId,
                    'field_value' => 'ie_val_' . bin2hex(random_bytes(6)),
                ];
            }
            $data['field_values'] = $fieldValues;
        }

        return $data;
    }

    /**
     * 通过 product_name 查找最近创建的授权记录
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
     * 追踪导入后创建的记录ID（用于清理）
     */
    private function trackImportedRecords(int $seriesId): void
    {
        $records = AuthorizationRecord::where('series_id', $seriesId)
            ->select()
            ->toArray();
        foreach ($records as $r) {
            if (!in_array($r['id'], $this->createdRecordIds)) {
                $this->createdRecordIds[] = $r['id'];
            }
        }
    }

    /**
     * Property 17: 授权记录导出导入往返一致性
     *
     * **Validates: Requirements 5.4**
     *
     * For any 授权记录集合，导出后再导入，导入后的记录数据应与原始记录一致。
     *
     * @test
     */
    public function testExportImportRoundTripConsistency(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // 1. 创建产品系列和字段模板
            $seriesId = $this->createProductSeries();
            $templateCount = mt_rand(1, 3);
            $templateIds = $this->createFieldTemplates($seriesId, $templateCount);

            // 2. 创建 1~3 条随机授权记录
            $recordCount = mt_rand(1, 3);
            $originalInputs = [];
            $originalRecordIds = [];

            for ($j = 0; $j < $recordCount; $j++) {
                $input = $this->generateRandomAuthorization($seriesId, $templateIds);
                $result = AuthorizationLogic::add($input);
                $this->assertTrue($result, "迭代 $i, 记录 $j: add() 应返回 true。错误: " . AuthorizationLogic::getError());

                $created = $this->findLastCreatedByProductName($input['product_name']);
                $this->assertNotNull($created, "迭代 $i, 记录 $j: 应找到创建的授权记录");

                $originalInputs[] = $input;
                $originalRecordIds[] = $created['id'];
            }

            // 3. 导出这些记录
            $exportResult = AuthorizationLogic::export(['ids' => $originalRecordIds]);
            $this->assertArrayHasKey('rows', $exportResult, "迭代 $i: 导出结果应包含 rows");
            $this->assertCount($recordCount, $exportResult['rows'], "迭代 $i: 导出行数应与创建记录数一致");

            // 4. 保存导出数据用于后续比较
            $exportedRows = $exportResult['rows'];

            // 5. 删除原始记录（硬删除）
            foreach ($originalRecordIds as $rid) {
                FieldValue::where('record_id', $rid)->delete();
                AuthorizationRecord::destroy($rid, true);
            }
            // 从追踪列表中移除已删除的ID
            $this->createdRecordIds = array_values(array_diff($this->createdRecordIds, $originalRecordIds));

            // 6. 通过导入重新创建记录
            $importResult = AuthorizationLogic::import(['rows' => $exportedRows]);
            $this->assertTrue($importResult, "迭代 $i: import() 应返回 true。错误: " . AuthorizationLogic::getError());

            // 7. 追踪导入后的记录用于清理
            $this->trackImportedRecords($seriesId);

            // 8. 验证导入后的记录与原始数据一致
            $importedRecords = AuthorizationRecord::with(['fieldValues'])
                ->where('series_id', $seriesId)
                ->select()
                ->toArray();

            $this->assertCount(
                $recordCount,
                $importedRecords,
                "迭代 $i: 导入后记录数应与原始记录数一致"
            );

            // 按 product_name 建立映射进行比较
            $importedMap = [];
            foreach ($importedRecords as $rec) {
                $importedMap[$rec['product_name']] = $rec;
            }

            foreach ($originalInputs as $idx => $original) {
                $pName = $original['product_name'];
                $this->assertArrayHasKey(
                    $pName,
                    $importedMap,
                    "迭代 $i, 记录 $idx: 导入后应存在 product_name=$pName 的记录"
                );

                $imported = $importedMap[$pName];

                // 验证核心字段一致
                $this->assertSame($original['product_name'], $imported['product_name'], "迭代 $i, 记录 $idx: product_name 应一致");
                $this->assertSame($original['auth_subject'], $imported['auth_subject'], "迭代 $i, 记录 $idx: auth_subject 应一致");
                $this->assertSame($original['domain'], $imported['domain'], "迭代 $i, 记录 $idx: domain 应一致");
                $this->assertSame($original['company_name'], $imported['company_name'], "迭代 $i, 记录 $idx: company_name 应一致");
                $this->assertSame($original['person_name'], $imported['person_name'], "迭代 $i, 记录 $idx: person_name 应一致");
                $this->assertSame($original['brand_name'], $imported['brand_name'], "迭代 $i, 记录 $idx: brand_name 应一致");
                $this->assertEquals($original['auth_status'], (int) $imported['auth_status'], "迭代 $i, 记录 $idx: auth_status 应一致");
                $this->assertEquals($original['auth_start_time'], (int) $imported['auth_start_time'], "迭代 $i, 记录 $idx: auth_start_time 应一致");
                $this->assertEquals($original['auth_end_time'], (int) $imported['auth_end_time'], "迭代 $i, 记录 $idx: auth_end_time 应一致");
                $this->assertEquals($original['series_id'], (int) $imported['series_id'], "迭代 $i, 记录 $idx: series_id 应一致");
                $this->assertSame($original['remark'], $imported['remark'], "迭代 $i, 记录 $idx: remark 应一致");

                // 验证自定义字段值一致
                if (!empty($original['field_values'])) {
                    $importedFvMap = [];
                    foreach ($imported['fieldValues'] as $fv) {
                        $importedFvMap[(int) $fv['template_id']] = $fv['field_value'];
                    }

                    $this->assertCount(
                        count($original['field_values']),
                        $imported['fieldValues'],
                        "迭代 $i, 记录 $idx: 自定义字段值数量应一致"
                    );

                    foreach ($original['field_values'] as $expectedFv) {
                        $tplId = $expectedFv['template_id'];
                        $this->assertArrayHasKey(
                            $tplId,
                            $importedFvMap,
                            "迭代 $i, 记录 $idx: 应存在 template_id=$tplId 的字段值"
                        );
                        $this->assertSame(
                            $expectedFv['field_value'],
                            $importedFvMap[$tplId],
                            "迭代 $i, 记录 $idx: template_id=$tplId 的字段值应一致"
                        );
                    }
                }
            }
        }
    }
}
