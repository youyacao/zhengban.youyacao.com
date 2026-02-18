<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\FieldTemplateLogic;
use app\adminapi\logic\verify\ProductSeriesLogic;
use app\common\model\verify\FieldTemplate;
use app\common\model\verify\ProductSeries;
use app\common\enum\verify\FieldTypeEnum;

/**
 * Feature: authorization-verification-system
 * Property 18: 字段 Key 唯一性约束
 * Property 15: 动态字段模板渲染
 *
 * **Validates: Requirements 6.2, 5.2, 6.3**
 */
class FieldTemplatePropertyTest extends TestCase
{
    private array $createdTemplateIds = [];
    private array $createdSeriesIds = [];

    protected function tearDown(): void
    {
        foreach ($this->createdTemplateIds as $id) {
            try {
                FieldTemplate::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdTemplateIds = [];

        foreach ($this->createdSeriesIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdSeriesIds = [];
    }

    private function createProductSeries(): int
    {
        $name = 'test_ft_series_' . bin2hex(random_bytes(8));
        $result = ProductSeriesLogic::add([
            'name'        => $name,
            'description' => 'temp series for field template test',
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

    private function getRandomFieldType(): string
    {
        $types = [
            FieldTypeEnum::URL,
            FieldTypeEnum::STRING,
            FieldTypeEnum::NUMBER,
            FieldTypeEnum::DATE,
            FieldTypeEnum::RADIO,
            FieldTypeEnum::CHECKBOX,
            FieldTypeEnum::IMAGE,
            FieldTypeEnum::FILE,
        ];
        return $types[array_rand($types)];
    }

    private function generateRandomFieldKey(): string
    {
        return 'field_' . bin2hex(random_bytes(6)) . '_' . mt_rand(1, 99999);
    }

    private function generateRandomFieldTemplate(int $seriesId, ?string $fieldKey = null): array
    {
        return [
            'series_id'        => $seriesId,
            'field_name'       => '字段_' . bin2hex(random_bytes(4)),
            'field_key'        => $fieldKey ?? $this->generateRandomFieldKey(),
            'field_type'       => $this->getRandomFieldType(),
            'is_required'      => mt_rand(0, 1),
            'is_frontend_show' => mt_rand(0, 1),
            'is_queryable'     => mt_rand(0, 1),
            'desensitize_rule' => mt_rand(0, 1) ? 'full' : 'partial',
            'options'          => '',
            'sort'             => mt_rand(0, 100),
        ];
    }

    private function trackCreatedTemplate(string $fieldKey, int $seriesId): void
    {
        $record = FieldTemplate::where('field_key', $fieldKey)
            ->where('series_id', $seriesId)
            ->order('id', 'desc')
            ->findOrEmpty();

        if (!$record->isEmpty()) {
            $this->createdTemplateIds[] = $record->id;
        }
    }

    /**
     * Property 18: 字段 Key 唯一性约束
     *
     * **Validates: Requirements 6.2**
     *
     * For any 产品系列，在同一系列下创建两个具有相同 field_key 的字段模板时，
     * 第二次创建应失败并返回错误。
     *
     * @test
     */
    public function testFieldKeyUniquenessConstraint(): void
    {
        $iterations = 100;

        $seriesId = $this->createProductSeries();

        for ($i = 0; $i < $iterations; $i++) {
            $fieldKey = $this->generateRandomFieldKey();

            // First creation should succeed
            $input1 = $this->generateRandomFieldTemplate($seriesId, $fieldKey);
            $result1 = FieldTemplateLogic::add($input1);
            $this->assertTrue($result1, "Iteration $i: first add() should return true. Error: " . FieldTemplateLogic::getError());
            $this->trackCreatedTemplate($fieldKey, $seriesId);

            // Second creation with same series_id and field_key should fail
            $input2 = $this->generateRandomFieldTemplate($seriesId, $fieldKey);
            $result2 = FieldTemplateLogic::add($input2);
            $this->assertFalse($result2, "Iteration $i: second add() with duplicate field_key '$fieldKey' should return false");
        }
    }

    /**
     * Property 15: 动态字段模板渲染
     *
     * **Validates: Requirements 5.2, 6.3**
     *
     * For any 产品系列及其关联的字段模板，获取该产品的字段模板列表时
     * 应返回所有已配置的字段定义。
     *
     * @test
     */
    public function testDynamicFieldTemplateRendering(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $seriesId = $this->createProductSeries();
            $n = mt_rand(1, 5);
            $expectedKeys = [];

            for ($j = 0; $j < $n; $j++) {
                $input = $this->generateRandomFieldTemplate($seriesId);
                $result = FieldTemplateLogic::add($input);
                $this->assertTrue($result, "Iteration $i, template $j: add() should return true. Error: " . FieldTemplateLogic::getError());
                $expectedKeys[] = $input['field_key'];
                $this->trackCreatedTemplate($input['field_key'], $seriesId);
            }

            // Query all templates for this series
            $templates = FieldTemplate::where('series_id', $seriesId)->select()->toArray();

            // Assert count matches
            $this->assertCount(
                $n,
                $templates,
                "Iteration $i: expected $n templates for series $seriesId, got " . count($templates)
            );

            // Assert all field_keys are present
            $actualKeys = array_column($templates, 'field_key');
            foreach ($expectedKeys as $key) {
                $this->assertContains(
                    $key,
                    $actualKeys,
                    "Iteration $i: field_key '$key' should be present in templates"
                );
            }
        }
    }
}
