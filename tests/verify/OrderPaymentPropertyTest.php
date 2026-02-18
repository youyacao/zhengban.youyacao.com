<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\api\logic\verify\OrderLogic;
use app\common\logic\PayNotifyLogic;
use app\common\model\verify\ProductSeries;
use app\common\model\verify\Package;
use app\common\model\verify\FieldTemplate;
use app\common\model\verify\VerifyOrder;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\FieldValue;
use app\common\model\Config;
use app\common\service\ConfigService;
use app\common\enum\verify\OrderStatusEnum;

/**
 * Feature: authorization-verification-system
 * 订单与支付属性测试
 *
 * Property 11: 订单创建完整性
 * Property 12: 支付回调与授权发放模式一致性
 * Property 13: 订单必填字段验证
 *
 * **Validates: Requirements 4.1, 4.3, 4.4, 4.5, 4.7, 10.2**
 */
class OrderPaymentPropertyTest extends TestCase
{
    /** @var int[] 创建的产品系列ID */
    private array $createdSeriesIds = [];
    /** @var int[] 创建的套餐ID */
    private array $createdPackageIds = [];
    /** @var int[] 创建的字段模板ID */
    private array $createdTemplateIds = [];
    /** @var int[] 创建的订单ID */
    private array $createdOrderIds = [];
    /** @var int[] 创建的授权记录ID */
    private array $createdRecordIds = [];
    /** @var string[] 创建的配置项键名 */
    private array $createdConfigKeys = [];

    protected function tearDown(): void
    {
        // 清理授权记录
        foreach ($this->createdRecordIds as $id) {
            try {
                AuthorizationRecord::destroy($id, true);
            } catch (\Throwable $e) {}
        }
        $this->createdRecordIds = [];

        // 清理订单
        foreach ($this->createdOrderIds as $id) {
            try {
                VerifyOrder::destroy($id, true);
            } catch (\Throwable $e) {}
        }
        $this->createdOrderIds = [];

        // 清理字段模板
        foreach ($this->createdTemplateIds as $id) {
            try {
                FieldTemplate::destroy($id, true);
            } catch (\Throwable $e) {}
        }
        $this->createdTemplateIds = [];

        // 清理套餐
        foreach ($this->createdPackageIds as $id) {
            try {
                Package::destroy($id, true);
            } catch (\Throwable $e) {}
        }
        $this->createdPackageIds = [];

        // 清理产品系列
        foreach ($this->createdSeriesIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {}
        }
        $this->createdSeriesIds = [];

        // 清理配置项
        foreach ($this->createdConfigKeys as $name) {
            try {
                Config::where('type', 'verify_setting')->where('name', $name)->delete();
            } catch (\Throwable $e) {}
        }
        $this->createdConfigKeys = [];
    }

    // ========== 数据生成器 ==========

    /**
     * 创建随机产品系列（is_show=1）
     */
    private function createRandomSeries(): ProductSeries
    {
        $series = ProductSeries::create([
            'name'        => 'test_ops_' . bin2hex(random_bytes(6)),
            'description' => '订单支付测试系列_' . mt_rand(1, 9999),
            'image'       => '',
            'content'     => '',
            'sort'        => mt_rand(0, 100),
            'is_show'     => 1,
        ]);
        $this->createdSeriesIds[] = $series->id;
        return $series;
    }

    /**
     * 创建随机套餐（is_show=1），关联指定系列
     */
    private function createRandomPackage(int $seriesId): Package
    {
        $price = round(mt_rand(1, 999999) / 100, 2); // 0.01 ~ 9999.99
        $package = Package::create([
            'series_id'  => $seriesId,
            'name'       => 'test_pkg_' . bin2hex(random_bytes(6)),
            'price'      => $price,
            'auth_type'  => ['按年', '永久', '按月'][mt_rand(0, 2)],
            'auth_scope' => '单域名_' . mt_rand(1, 100),
            'description'=> '测试套餐描述',
            'sort'       => mt_rand(0, 100),
            'is_show'    => 1,
        ]);
        $this->createdPackageIds[] = $package->id;
        return $package;
    }

    /**
     * 生成随机授权信息
     */
    private function generateRandomAuthInfo(): array
    {
        return [
            'auth_subject' => 'subject_' . bin2hex(random_bytes(4)),
            'domain'       => bin2hex(random_bytes(4)) . '.example.com',
            'company_name' => 'company_' . bin2hex(random_bytes(4)),
            'person_name'  => 'person_' . bin2hex(random_bytes(3)),
            'brand_name'   => 'brand_' . bin2hex(random_bytes(3)),
        ];
    }

    /**
     * 创建必填字段模板
     */
    private function createRequiredFieldTemplate(int $seriesId, string $fieldKey, string $fieldName): FieldTemplate
    {
        $template = FieldTemplate::create([
            'series_id'        => $seriesId,
            'field_name'       => $fieldName,
            'field_key'        => $fieldKey,
            'field_type'       => 'string',
            'is_required'      => 1,
            'is_frontend_show' => 1,
            'is_queryable'     => 0,
            'desensitize_rule' => 'full',
            'options'          => '',
            'sort'             => 0,
        ]);
        $this->createdTemplateIds[] = $template->id;
        return $template;
    }

    /**
     * 设置授权发放模式配置
     */
    private function setAuthMode(string $mode): void
    {
        ConfigService::set('verify_setting', 'verify_auth_mode', $mode);
        if (!in_array('verify_auth_mode', $this->createdConfigKeys)) {
            $this->createdConfigKeys[] = 'verify_auth_mode';
        }
    }

    // ========== 属性测试 ==========

    /**
     * Property 11: 订单创建完整性
     *
     * **Validates: Requirements 4.1**
     *
     * For any 有效的套餐选择和授权信息，提交订单后应生成一条订单记录，
     * 订单金额等于所选套餐价格，订单状态为"待支付"(0)。
     *
     * @test
     */
    public function testOrderCreationIntegrity(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // 1. 创建随机产品系列
            $series = $this->createRandomSeries();

            // 2. 创建随机套餐（随机价格）
            $package = $this->createRandomPackage($series->id);

            // 3. 生成随机授权信息
            $authInfo = $this->generateRandomAuthInfo();

            // 4. 调用 OrderLogic::submit()
            $result = OrderLogic::submit([
                'package_id'    => $package->id,
                'auth_info'     => $authInfo,
                'contact_name'  => 'tester_' . bin2hex(random_bytes(3)),
                'contact_phone' => '138' . mt_rand(10000000, 99999999),
                'contact_email' => bin2hex(random_bytes(4)) . '@test.com',
            ]);

            $this->assertNotFalse(
                $result,
                "迭代 $i: 订单创建应成功。错误: " . OrderLogic::getError()
            );
            $this->assertIsArray($result, "迭代 $i: submit 应返回数组");
            $this->assertArrayHasKey('order_id', $result, "迭代 $i: 返回应包含 order_id");
            $this->assertArrayHasKey('order_sn', $result, "迭代 $i: 返回应包含 order_sn");

            // 记录订单ID用于清理
            $this->createdOrderIds[] = $result['order_id'];

            // 5. 验证返回的 order_amount 等于套餐价格（使用 bccomp 避免小数格式差异）
            $this->assertEquals(
                0,
                bccomp((string) $package->price, (string) $result['order_amount'], 2),
                "迭代 $i: 返回的 order_amount({$result['order_amount']}) 应等于套餐价格({$package->price})"
            );

            // 6. 从数据库验证订单记录
            $order = VerifyOrder::findOrEmpty($result['order_id']);
            $this->assertFalse($order->isEmpty(), "迭代 $i: 订单记录应存在于数据库中");
            $this->assertEquals(
                0,
                bccomp((string) $package->price, (string) $order->order_amount, 2),
                "迭代 $i: 数据库中 order_amount({$order->order_amount}) 应等于套餐价格({$package->price})"
            );
            $this->assertEquals(
                OrderStatusEnum::PENDING_PAY,
                (int) $order->order_status,
                "迭代 $i: order_status 应为 PENDING_PAY(0)，实际为 {$order->order_status}"
            );
        }
    }

    /**
     * Property 12: 支付回调与授权发放模式一致性
     *
     * **Validates: Requirements 4.3, 4.4, 4.5, 10.2**
     *
     * For any 已支付订单：
     * - 当 verify_auth_mode='auto' 时，PayNotifyLogic::verify_order() 应自动生成
     *   AuthorizationRecord 并设置 order_status=COMPLETED(2)
     * - 当 verify_auth_mode='manual' 时，PayNotifyLogic::verify_order() 应设置
     *   order_status=PAID_PENDING_REVIEW(1) 且不生成 AuthorizationRecord
     *
     * @test
     */
    public function testPayCallbackAuthModeConsistency(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // 创建测试数据
            $series = $this->createRandomSeries();
            $package = $this->createRandomPackage($series->id);
            $authInfo = $this->generateRandomAuthInfo();

            // ===== 测试自动发放模式 =====
            $this->setAuthMode('auto');

            // 创建订单
            $resultAuto = OrderLogic::submit([
                'package_id'    => $package->id,
                'auth_info'     => $authInfo,
                'contact_name'  => 'auto_' . bin2hex(random_bytes(3)),
                'contact_phone' => '139' . mt_rand(10000000, 99999999),
                'contact_email' => bin2hex(random_bytes(4)) . '@test.com',
            ]);
            $this->assertNotFalse($resultAuto, "迭代 $i (auto): 订单创建应成功。错误: " . OrderLogic::getError());
            $this->createdOrderIds[] = $resultAuto['order_id'];

            $orderAuto = VerifyOrder::findOrEmpty($resultAuto['order_id']);
            $orderSnAuto = $orderAuto->order_sn;

            // 调用支付回调
            $handleResult = PayNotifyLogic::handle('verify_order', $orderSnAuto, [
                'transaction_id' => 'TX_AUTO_' . bin2hex(random_bytes(8)),
            ]);
            $this->assertTrue(
                $handleResult === true,
                "迭代 $i (auto): PayNotifyLogic::handle 应返回 true。错误: " . (is_string($handleResult) ? $handleResult : '')
            );

            // 重新加载订单
            $orderAuto = VerifyOrder::findOrEmpty($resultAuto['order_id']);
            $this->assertEquals(
                OrderStatusEnum::COMPLETED,
                (int) $orderAuto->order_status,
                "迭代 $i (auto): order_status 应为 COMPLETED(2)，实际为 {$orderAuto->order_status}"
            );
            $this->assertGreaterThan(
                0,
                (int) $orderAuto->record_id,
                "迭代 $i (auto): record_id 应大于 0（应生成授权记录）"
            );

            // 验证授权记录存在
            $authRecord = AuthorizationRecord::findOrEmpty((int) $orderAuto->record_id);
            $this->assertFalse(
                $authRecord->isEmpty(),
                "迭代 $i (auto): 授权记录应存在"
            );
            $this->assertEquals(
                $series->id,
                (int) $authRecord->series_id,
                "迭代 $i (auto): 授权记录的 series_id 应匹配"
            );
            $this->createdRecordIds[] = (int) $orderAuto->record_id;

            // ===== 测试人工审核模式 =====
            $this->setAuthMode('manual');

            // 创建新订单
            $resultManual = OrderLogic::submit([
                'package_id'    => $package->id,
                'auth_info'     => $authInfo,
                'contact_name'  => 'manual_' . bin2hex(random_bytes(3)),
                'contact_phone' => '137' . mt_rand(10000000, 99999999),
                'contact_email' => bin2hex(random_bytes(4)) . '@test.com',
            ]);
            $this->assertNotFalse($resultManual, "迭代 $i (manual): 订单创建应成功。错误: " . OrderLogic::getError());
            $this->createdOrderIds[] = $resultManual['order_id'];

            $orderManual = VerifyOrder::findOrEmpty($resultManual['order_id']);
            $orderSnManual = $orderManual->order_sn;

            // 调用支付回调
            $handleResult2 = PayNotifyLogic::handle('verify_order', $orderSnManual, [
                'transaction_id' => 'TX_MANUAL_' . bin2hex(random_bytes(8)),
            ]);
            $this->assertTrue(
                $handleResult2 === true,
                "迭代 $i (manual): PayNotifyLogic::handle 应返回 true。错误: " . (is_string($handleResult2) ? $handleResult2 : '')
            );

            // 重新加载订单
            $orderManual = VerifyOrder::findOrEmpty($resultManual['order_id']);
            $this->assertEquals(
                OrderStatusEnum::PAID_PENDING_REVIEW,
                (int) $orderManual->order_status,
                "迭代 $i (manual): order_status 应为 PAID_PENDING_REVIEW(1)，实际为 {$orderManual->order_status}"
            );
            $this->assertEquals(
                0,
                (int) $orderManual->record_id,
                "迭代 $i (manual): record_id 应为 0（不应生成授权记录）"
            );
        }
    }

    /**
     * Property 13: 订单必填字段验证
     *
     * **Validates: Requirements 4.7**
     *
     * For any 套餐关联的字段模板中标记为必填的字段，如果提交订单时缺少该字段值，
     * 则订单创建应被拒绝；提供必填字段后应成功。
     *
     * @test
     */
    public function testOrderRequiredFieldValidation(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // 1. 创建产品系列和套餐
            $series = $this->createRandomSeries();
            $package = $this->createRandomPackage($series->id);

            // 2. 创建必填字段模板
            $fieldKey = 'required_field_' . bin2hex(random_bytes(4));
            $fieldName = '必填测试字段_' . mt_rand(1, 9999);
            $this->createRequiredFieldTemplate($series->id, $fieldKey, $fieldName);

            // 3. 不提供必填字段，提交订单应失败
            $authInfoMissing = $this->generateRandomAuthInfo();
            // 确保不包含必填字段的 key
            unset($authInfoMissing[$fieldKey]);

            $resultFail = OrderLogic::submit([
                'package_id'    => $package->id,
                'auth_info'     => $authInfoMissing,
                'contact_name'  => 'fail_' . bin2hex(random_bytes(3)),
                'contact_phone' => '136' . mt_rand(10000000, 99999999),
                'contact_email' => bin2hex(random_bytes(4)) . '@test.com',
            ]);

            $this->assertFalse(
                $resultFail,
                "迭代 $i: 缺少必填字段时订单创建应失败"
            );

            $error = OrderLogic::getError();
            $this->assertNotEmpty(
                $error,
                "迭代 $i: 缺少必填字段时应返回错误信息"
            );

            // 4. 提供必填字段，提交订单应成功
            $authInfoComplete = $this->generateRandomAuthInfo();
            $authInfoComplete[$fieldKey] = '测试值_' . bin2hex(random_bytes(4));

            $resultSuccess = OrderLogic::submit([
                'package_id'    => $package->id,
                'auth_info'     => $authInfoComplete,
                'contact_name'  => 'pass_' . bin2hex(random_bytes(3)),
                'contact_phone' => '135' . mt_rand(10000000, 99999999),
                'contact_email' => bin2hex(random_bytes(4)) . '@test.com',
            ]);

            $this->assertNotFalse(
                $resultSuccess,
                "迭代 $i: 提供必填字段后订单创建应成功。错误: " . OrderLogic::getError()
            );
            $this->assertIsArray($resultSuccess, "迭代 $i: submit 应返回数组");
            $this->createdOrderIds[] = $resultSuccess['order_id'];
        }
    }
}
