<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\ProductSeriesLogic;
use app\common\model\verify\ProductSeries;

/**
 * Feature: authorization-verification-system, Property 9: 产品系列 CRUD 往返一致性
 *
 * **Validates: Requirements 3.4**
 *
 * For any 产品系列数据，创建后通过详情接口读取应返回与创建时一致的名称、简介、封面图。
 */
class ProductSeriesPropertyTest extends TestCase
{
    /**
     * IDs of product series created during tests, for cleanup.
     */
    private array $createdIds = [];

    protected function tearDown(): void
    {
        foreach ($this->createdIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {
                // ignore cleanup errors
            }
        }
        $this->createdIds = [];
    }

    /**
     * Generate a random product series data set.
     */
    private function generateRandomProductSeries(): array
    {
        return [
            'name'        => 'test_series_' . bin2hex(random_bytes(8)) . '_' . mt_rand(1, 99999),
            'description' => '简介_' . bin2hex(random_bytes(mt_rand(5, 50))),
            'image'       => 'https://test-cdn.example.com/uploads/' . bin2hex(random_bytes(8)) . '.png',
            'content'     => '<p>' . bin2hex(random_bytes(mt_rand(10, 80))) . '</p>',
            'sort'        => mt_rand(0, 100),
            'is_show'     => 1,
        ];
    }

    /**
     * Find the most recently created product series matching the given name.
     */
    private function findLastCreatedByName(string $name): ?array
    {
        $record = ProductSeries::where('name', $name)
            ->order('id', 'desc')
            ->findOrEmpty();

        if ($record->isEmpty()) {
            return null;
        }

        $data = $record->toArray();
        $this->createdIds[] = $data['id'];
        return $data;
    }

    /**
     * Property 9: 产品系列 CRUD 往返一致性
     *
     * For any 产品系列数据，创建后通过详情接口读取应返回与创建时一致的名称、简介、封面图。
     *
     * @test
     */
    public function testProductSeriesCrudRoundTripConsistency(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $input = $this->generateRandomProductSeries();

            // Create via ProductSeriesLogic::add()
            $result = ProductSeriesLogic::add($input);
            $this->assertTrue($result, "Iteration $i: add() should return true. Error: " . ProductSeriesLogic::getError());

            // Find the created record by unique name
            $created = $this->findLastCreatedByName($input['name']);
            $this->assertNotNull($created, "Iteration $i: should find created product series by name");

            // Read via ProductSeriesLogic::detail()
            $detail = ProductSeriesLogic::detail(['id' => $created['id']]);
            $this->assertNotEmpty($detail, "Iteration $i: detail() should return non-empty data");

            // Assert round-trip consistency for name, description, image
            $this->assertSame(
                $input['name'],
                $detail['name'],
                "Iteration $i: name should match"
            );
            $this->assertSame(
                $input['description'],
                $detail['description'],
                "Iteration $i: description should match"
            );
            $this->assertSame(
                $input['image'],
                $detail['image'],
                "Iteration $i: image should match"
            );
        }
    }
}
