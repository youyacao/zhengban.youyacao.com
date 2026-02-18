<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\api\logic\verify\ProductLogic;
use app\common\model\verify\ProductSeries;
use app\common\model\verify\Package;

/**
 * Feature: authorization-verification-system, Property 8: 产品详情包含完整套餐信息
 *
 * **Validates: Requirements 3.1, 3.2, 3.3**
 *
 * 对于任意已上架产品系列，调用详情接口返回的套餐列表应包含该系列下所有已上架套餐，
 * 且每个套餐包含完整的名称、价格、有效期等信息。
 */
class ProductDetailPropertyTest extends TestCase
{
    /**
     * 本次迭代中创建的产品系列ID，用于清理
     */
    private array $seriesIds = [];

    /**
     * 本次迭代中创建的套餐ID，用于清理
     */
    private array $packageIds = [];

    protected function tearDown(): void
    {
        $this->cleanup();
    }

    /**
     * 清理本次迭代创建的测试数据
     */
    private function cleanup(): void
    {
        foreach ($this->packageIds as $id) {
            try {
                Package::destroy($id, true);
            } catch (\Throwable $e) {
                // 忽略清理错误
            }
        }
        $this->packageIds = [];

        foreach ($this->seriesIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {
                // 忽略清理错误
            }
        }
        $this->seriesIds = [];
    }

    /**
     * 生成随机产品系列（is_show=1）并插入数据库
     *
     * @return int 产品系列ID
     */
    private function createRandomSeries(): int
    {
        $now = time();
        $model = new ProductSeries();
        $model->save([
            'name'        => 'pdt_test_' . bin2hex(random_bytes(6)),
            'description' => '属性测试产品简介_' . bin2hex(random_bytes(8)),
            'image'       => '/test/image_' . mt_rand(1, 9999) . '.png',
            'content'     => '<p>属性测试详情内容</p>',
            'sort'        => mt_rand(0, 100),
            'is_show'     => 1,
            'create_time' => $now,
            'update_time' => $now,
        ]);
        $id = (int) $model->id;
        $this->seriesIds[] = $id;
        return $id;
    }

    /**
     * 生成随机套餐并插入数据库
     *
     * @param int $seriesId 关联的产品系列ID
     * @param int $isShow 是否上架（0或1）
     * @return array 插入的套餐数据（含id）
     */
    private function createRandomPackage(int $seriesId, int $isShow): array
    {
        $now = time();
        $authTypes = ['按年', '永久', '按设备数', '按域名数'];
        $data = [
            'series_id'   => $seriesId,
            'name'        => 'pkg_test_' . bin2hex(random_bytes(6)),
            'price'       => round(mt_rand(100, 99999) / 100, 2),
            'auth_type'   => $authTypes[array_rand($authTypes)],
            'auth_scope'  => '授权范围_' . bin2hex(random_bytes(4)),
            'description' => '套餐功能描述_' . bin2hex(random_bytes(8)),
            'sort'        => mt_rand(0, 100),
            'is_show'     => $isShow,
            'create_time' => $now,
            'update_time' => $now,
        ];

        $model = new Package();
        $model->save($data);
        $id = (int) $model->id;
        $this->packageIds[] = $id;

        $data['id'] = $id;
        return $data;
    }

    /**
     * Property 8: 产品详情包含完整套餐信息
     *
     * 对于任意已上架产品系列，调用详情接口返回的套餐列表应包含该系列下所有已上架套餐，
     * 且每个套餐包含完整的名称、价格、授权范围和功能描述字段。
     * 同时验证 seriesList 中的价格范围（min_price, max_price）与实际套餐价格一致。
     *
     * **Validates: Requirements 3.1, 3.2, 3.3**
     *
     * @test
     */
    public function testProductDetailContainsCompletePackageInfo(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // 1. 生成随机已上架产品系列
            $seriesId = $this->createRandomSeries();

            // 2. 生成 1~5 个随机套餐，混合 is_show=0 和 is_show=1
            $totalPackages = mt_rand(1, 5);
            $allPackages = [];
            $publishedPackages = [];

            for ($j = 0; $j < $totalPackages; $j++) {
                // 确保至少有一个已上架套餐
                $isShow = ($j === 0) ? 1 : mt_rand(0, 1);
                $pkg = $this->createRandomPackage($seriesId, $isShow);
                $allPackages[] = $pkg;
                if ($isShow === 1) {
                    $publishedPackages[] = $pkg;
                }
            }

            // 3. 调用 ProductLogic::detail($seriesId)
            $detail = ProductLogic::detail($seriesId);

            $this->assertIsArray($detail, "Iteration $i: detail() 应返回数组");
            $this->assertArrayHasKey('packages', $detail, "Iteration $i: 详情应包含 packages 字段");

            $returnedPackages = $detail['packages'];

            // 4. 验证返回的套餐列表恰好包含所有已上架套餐
            $returnedIds = array_column($returnedPackages, 'id');
            $expectedIds = array_column($publishedPackages, 'id');

            sort($returnedIds);
            sort($expectedIds);

            $this->assertEquals(
                $expectedIds,
                $returnedIds,
                "Iteration $i: 返回的套餐ID集合应与已上架套餐ID集合完全一致"
            );

            // 5. 验证每个返回的套餐包含必需字段
            $requiredFields = ['id', 'name', 'price', 'auth_type', 'auth_scope', 'description'];
            foreach ($returnedPackages as $idx => $pkg) {
                foreach ($requiredFields as $field) {
                    $this->assertArrayHasKey(
                        $field,
                        $pkg,
                        "Iteration $i, package index $idx: 套餐应包含字段 '$field'"
                    );
                }

                // 验证字段值非空（name 和 price 必须有值）
                $this->assertNotEmpty(
                    $pkg['name'],
                    "Iteration $i, package index $idx: 套餐名称不应为空"
                );
                $this->assertGreaterThan(
                    0,
                    (float) $pkg['price'],
                    "Iteration $i, package index $idx: 套餐价格应大于0"
                );
            }

            // 6. 验证 seriesList 中的价格范围与实际套餐价格一致
            $seriesListResult = ProductLogic::seriesList(1, 1000);
            $this->assertArrayHasKey('lists', $seriesListResult, "Iteration $i: seriesList 应返回 lists");

            // 从列表中找到当前产品系列
            $foundSeries = null;
            foreach ($seriesListResult['lists'] as $item) {
                if ((int) $item['id'] === $seriesId) {
                    $foundSeries = $item;
                    break;
                }
            }

            $this->assertNotNull($foundSeries, "Iteration $i: seriesList 应包含当前产品系列");

            // 计算已上架套餐的实际价格范围
            $publishedPrices = array_map(fn($p) => (float) $p['price'], $publishedPackages);
            $expectedMinPrice = !empty($publishedPrices) ? min($publishedPrices) : 0;
            $expectedMaxPrice = !empty($publishedPrices) ? max($publishedPrices) : 0;

            $this->assertEquals(
                $expectedMinPrice,
                (float) $foundSeries['min_price'],
                "Iteration $i: min_price 应等于已上架套餐的最低价格"
            );
            $this->assertEquals(
                $expectedMaxPrice,
                (float) $foundSeries['max_price'],
                "Iteration $i: max_price 应等于已上架套餐的最高价格"
            );

            // 7. 每次迭代后清理数据
            $this->cleanup();
        }
    }
}
