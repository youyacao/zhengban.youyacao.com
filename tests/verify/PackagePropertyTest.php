<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\PackageLogic;
use app\adminapi\logic\verify\ProductSeriesLogic;
use app\common\model\verify\Package;
use app\common\model\verify\ProductSeries;

/**
 * Feature: authorization-verification-system, Property 10: 套餐 CRUD 往返一致性
 *
 * **Validates: Requirements 3.5**
 *
 * For any 套餐数据，创建后通过详情接口读取应返回与创建时一致的名称、价格、授权类型、授权范围。
 */
class PackagePropertyTest extends TestCase
{
    /**
     * IDs of packages created during tests, for cleanup.
     */
    private array $createdPackageIds = [];

    /**
     * IDs of product series created during tests, for cleanup.
     */
    private array $createdSeriesIds = [];

    protected function tearDown(): void
    {
        foreach ($this->createdPackageIds as $id) {
            try {
                Package::destroy($id, true);
            } catch (\Throwable $e) {
                // ignore cleanup errors
            }
        }
        $this->createdPackageIds = [];

        foreach ($this->createdSeriesIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {
                // ignore cleanup errors
            }
        }
        $this->createdSeriesIds = [];
    }

    /**
     * Create a product series and return its ID (needed as FK for packages).
     */
    private function createProductSeries(): int
    {
        $name = 'test_pkg_series_' . bin2hex(random_bytes(8));
        $result = ProductSeriesLogic::add([
            'name'        => $name,
            'description' => 'temp series for package test',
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
     * Generate a random package data set.
     */
    private function generateRandomPackage(int $seriesId): array
    {
        $authTypes = ['按年', '永久', '按设备', '按域名'];
        $authScopes = ['单域名', '多域名(5个)', '不限域名', '单设备', '10设备'];

        return [
            'series_id'  => $seriesId,
            'name'       => 'test_pkg_' . bin2hex(random_bytes(8)) . '_' . mt_rand(1, 99999),
            'price'      => round(mt_rand(100, 999900) / 100, 2),
            'auth_type'  => $authTypes[array_rand($authTypes)],
            'auth_scope' => $authScopes[array_rand($authScopes)],
            'description'=> '<p>' . bin2hex(random_bytes(mt_rand(5, 40))) . '</p>',
            'sort'       => mt_rand(0, 100),
            'is_show'    => 1,
        ];
    }

    /**
     * Find the most recently created package matching the given name.
     */
    private function findLastCreatedByName(string $name): ?array
    {
        $record = Package::where('name', $name)
            ->order('id', 'desc')
            ->findOrEmpty();

        if ($record->isEmpty()) {
            return null;
        }

        $data = $record->toArray();
        $this->createdPackageIds[] = $data['id'];
        return $data;
    }

    /**
     * Property 10: 套餐 CRUD 往返一致性
     *
     * For any 套餐数据，创建后通过详情接口读取应返回与创建时一致的名称、价格、授权类型、授权范围。
     *
     * @test
     */
    public function testPackageCrudRoundTripConsistency(): void
    {
        $iterations = 100;

        // Create a single product series to use as FK for all packages
        $seriesId = $this->createProductSeries();

        for ($i = 0; $i < $iterations; $i++) {
            $input = $this->generateRandomPackage($seriesId);

            // Create via PackageLogic::add()
            $result = PackageLogic::add($input);
            $this->assertTrue($result, "Iteration $i: add() should return true. Error: " . PackageLogic::getError());

            // Find the created record by unique name
            $created = $this->findLastCreatedByName($input['name']);
            $this->assertNotNull($created, "Iteration $i: should find created package by name");

            // Read via PackageLogic::detail()
            $detail = PackageLogic::detail(['id' => $created['id']]);
            $this->assertNotEmpty($detail, "Iteration $i: detail() should return non-empty data");

            // Assert round-trip consistency for name, price, auth_type, auth_scope
            $this->assertSame(
                $input['name'],
                $detail['name'],
                "Iteration $i: name should match"
            );
            $this->assertEquals(
                $input['price'],
                (float) $detail['price'],
                "Iteration $i: price should match"
            );
            $this->assertSame(
                $input['auth_type'],
                $detail['auth_type'],
                "Iteration $i: auth_type should match"
            );
            $this->assertSame(
                $input['auth_scope'],
                $detail['auth_scope'],
                "Iteration $i: auth_scope should match"
            );
        }
    }
}
