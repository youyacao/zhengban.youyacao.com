<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\VerifyOrderLogic;
use app\adminapi\logic\verify\ProductSeriesLogic;
use app\adminapi\logic\verify\PackageLogic;
use app\common\model\verify\VerifyOrder;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\ProductSeries;
use app\common\model\verify\Package;
use app\common\enum\verify\OrderStatusEnum;

/**
 * Feature: authorization-verification-system
 * Property 21: 订单审核状态转换正确性
 *
 * **Validates: Requirements 7.3, 7.4**
 */
class VerifyOrderPropertyTest extends TestCase
{
    private array $createdOrderIds = [];
    private array $createdRecordIds = [];
    private array $createdPackageIds = [];
    private array $createdSeriesIds = [];

    protected function tearDown(): void
    {
        // Clean up authorization records
        foreach ($this->createdRecordIds as $id) {
            try {
                AuthorizationRecord::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdRecordIds = [];

        // Clean up orders
        foreach ($this->createdOrderIds as $id) {
            try {
                VerifyOrder::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdOrderIds = [];

        // Clean up packages
        foreach ($this->createdPackageIds as $id) {
            try {
                Package::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdPackageIds = [];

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
        $name = 'test_order_series_' . bin2hex(random_bytes(8));
        $result = ProductSeriesLogic::add([
            'name'        => $name,
            'description' => 'temp series for order audit test',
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
     * Create a package for testing.
     */
    private function createPackage(int $seriesId): int
    {
        $name = 'test_order_pkg_' . bin2hex(random_bytes(8));
        $price = round(mt_rand(100, 99999) / 100, 2);
        $result = PackageLogic::add([
            'series_id'  => $seriesId,
            'name'       => $name,
            'price'      => $price,
            'auth_type'  => '永久',
            'auth_scope' => '单域名',
            'is_show'    => 1,
        ]);

        if (!$result) {
            throw new \RuntimeException('Failed to create package: ' . PackageLogic::getError());
        }

        $record = Package::where('name', $name)
            ->order('id', 'desc')
            ->findOrEmpty();

        $id = $record->id;
        $this->createdPackageIds[] = $id;
        return $id;
    }

    /**
     * Create a VerifyOrder with PAID_PENDING_REVIEW status directly via model.
     */
    private function createPendingReviewOrder(int $seriesId, int $packageId): int
    {
        $orderSn = 'TEST' . date('YmdHis') . mt_rand(100000, 999999);
        $authInfo = json_encode([
            'product_name' => 'product_' . bin2hex(random_bytes(4)),
            'auth_subject' => 'subject_' . bin2hex(random_bytes(4)),
            'domain'       => bin2hex(random_bytes(4)) . '.example.com',
            'company_name' => 'company_' . bin2hex(random_bytes(4)),
            'person_name'  => 'person_' . bin2hex(random_bytes(3)),
            'brand_name'   => 'brand_' . bin2hex(random_bytes(3)),
            'auth_end_time' => 0,
        ]);

        $order = VerifyOrder::create([
            'order_sn'      => $orderSn,
            'package_id'    => $packageId,
            'series_id'     => $seriesId,
            'contact_name'  => 'tester_' . bin2hex(random_bytes(3)),
            'contact_phone' => '138' . mt_rand(10000000, 99999999),
            'contact_email' => bin2hex(random_bytes(4)) . '@test.com',
            'auth_info'     => $authInfo,
            'order_amount'  => round(mt_rand(100, 99999) / 100, 2),
            'pay_way'       => mt_rand(1, 2),
            'pay_status'    => 1,
            'order_status'  => OrderStatusEnum::PAID_PENDING_REVIEW,
            'pay_sn'        => '',
            'transaction_id' => '',
            'pay_time'      => time(),
            'record_id'     => 0,
            'reject_reason' => '',
        ]);

        $id = $order->id;
        $this->createdOrderIds[] = $id;
        return $id;
    }

    /**
     * Generate a random reject reason string.
     */
    private function generateRandomRejectReason(): string
    {
        $reasons = [
            '信息不完整',
            '授权主体信息有误',
            '域名格式不正确',
            '联系方式无法验证',
            '重复订单',
            '支付金额异常',
        ];
        $base = $reasons[array_rand($reasons)];
        return $base . '_' . bin2hex(random_bytes(4));
    }

    /**
     * Property 21: 订单审核状态转换正确性
     *
     * **Validates: Requirements 7.3, 7.4**
     *
     * For any "待审核"状态的订单，审核通过操作应将状态更新为"已完成"并生成授权记录；
     * 审核拒绝操作应将状态更新为"已拒绝"并保存拒绝原因，不生成授权记录。
     *
     * @test
     */
    public function testOrderAuditStatusTransitionCorrectness(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Create shared test data
            $seriesId = $this->createProductSeries();
            $packageId = $this->createPackage($seriesId);

            if ($i % 2 === 0) {
                // --- Test approve ---
                $orderId = $this->createPendingReviewOrder($seriesId, $packageId);

                $result = VerifyOrderLogic::audit([
                    'id'     => $orderId,
                    'action' => 'approve',
                ]);
                $this->assertTrue($result, "Iteration $i (approve): audit should return true. Error: " . VerifyOrderLogic::getError());

                // Reload order
                $order = VerifyOrder::findOrEmpty($orderId);
                $this->assertFalse($order->isEmpty(), "Iteration $i (approve): order should exist");
                $this->assertEquals(
                    OrderStatusEnum::COMPLETED,
                    (int) $order->order_status,
                    "Iteration $i (approve): order_status should be COMPLETED (2), got {$order->order_status}"
                );

                // Assert authorization record was created
                $this->assertGreaterThan(
                    0,
                    (int) $order->record_id,
                    "Iteration $i (approve): record_id should be > 0"
                );

                // Track the created authorization record for cleanup
                $this->createdRecordIds[] = (int) $order->record_id;

                // Verify the authorization record exists
                $authRecord = AuthorizationRecord::findOrEmpty((int) $order->record_id);
                $this->assertFalse($authRecord->isEmpty(), "Iteration $i (approve): authorization record should exist");
                $this->assertEquals(
                    $seriesId,
                    (int) $authRecord->series_id,
                    "Iteration $i (approve): auth record series_id should match order series_id"
                );
            } else {
                // --- Test reject ---
                $orderId = $this->createPendingReviewOrder($seriesId, $packageId);
                $rejectReason = $this->generateRandomRejectReason();

                $result = VerifyOrderLogic::audit([
                    'id'            => $orderId,
                    'action'        => 'reject',
                    'reject_reason' => $rejectReason,
                ]);
                $this->assertTrue($result, "Iteration $i (reject): audit should return true. Error: " . VerifyOrderLogic::getError());

                // Reload order
                $order = VerifyOrder::findOrEmpty($orderId);
                $this->assertFalse($order->isEmpty(), "Iteration $i (reject): order should exist");
                $this->assertEquals(
                    OrderStatusEnum::REJECTED,
                    (int) $order->order_status,
                    "Iteration $i (reject): order_status should be REJECTED (3), got {$order->order_status}"
                );

                // Assert reject reason matches
                $this->assertSame(
                    $rejectReason,
                    $order->reject_reason,
                    "Iteration $i (reject): reject_reason should match"
                );

                // Assert no authorization record was created
                $this->assertEquals(
                    0,
                    (int) $order->record_id,
                    "Iteration $i (reject): record_id should be 0 (no auth record)"
                );
            }
        }
    }
}
