<?php

namespace app\api\logic\verify;

use app\common\logic\BaseLogic;
use app\common\logic\PaymentLogic;
use app\common\logic\PayNotifyLogic;
use app\common\model\verify\FieldTemplate;
use app\common\model\verify\Package;
use app\common\model\verify\VerifyOrder;
use app\common\enum\verify\OrderStatusEnum;
use app\common\enum\PayEnum;
use app\common\service\pay\AliPayService;
use think\facade\Log;

/**
 * 客户端订单逻辑
 * Class OrderLogic
 * @package app\api\logic\verify
 */
class OrderLogic extends BaseLogic
{
    /**
     * @notes 生成订单编号
     * @return string
     */
    private static function generateOrderSn(): string
    {
        return 'VO' . date('YmdHis') . mt_rand(100000, 999999);
    }

    /**
     * @notes 提交订单
     * @param array $params
     * @return array|false
     */
    public static function submit(array $params)
    {
        try {
            // 验证套餐是否存在且上架
            $package = Package::where('id', $params['package_id'])
                ->where('is_show', 1)
                ->findOrEmpty();

            if ($package->isEmpty()) {
                throw new \Exception('套餐不存在或已下架');
            }

            // 获取套餐关联的产品系列的字段模板
            $fieldTemplates = FieldTemplate::where('series_id', $package->series_id)
                ->select()
                ->toArray();

            // 验证必填字段
            $authInfo = $params['auth_info'] ?? [];
            if (is_string($authInfo)) {
                $authInfo = json_decode($authInfo, true) ?: [];
            }

            foreach ($fieldTemplates as $template) {
                if ($template['is_required']) {
                    $fieldValue = $authInfo[$template['field_key']] ?? '';
                    if ($fieldValue === '' || $fieldValue === null) {
                        throw new \Exception('请填写必填字段：' . $template['field_name']);
                    }
                }
            }

            // 生成订单编号
            $orderSn = self::generateOrderSn();

            // 创建订单
            $order = VerifyOrder::create([
                'order_sn'      => $orderSn,
                'package_id'    => $package->id,
                'series_id'     => $package->series_id,
                'contact_name'  => $params['contact_name'] ?? '',
                'contact_phone' => $params['contact_phone'] ?? '',
                'contact_email' => $params['contact_email'] ?? '',
                'auth_info'     => json_encode($authInfo, JSON_UNESCAPED_UNICODE),
                'order_amount'  => $package->price,
                'pay_way'       => 0,
                'pay_status'    => 0,
                'order_status'  => OrderStatusEnum::PENDING_PAY,
            ]);

            return [
                'order_id' => $order->id,
                'order_sn' => $orderSn,
                'order_amount' => $package->price,
            ];
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 发起支付
     * @param array $params
     * @return array|false
     */
    public static function prepay(array $params)
    {
        try {
            $order = VerifyOrder::where('id', $params['order_id'])->findOrEmpty();

            if ($order->isEmpty()) {
                throw new \Exception('订单不存在');
            }

            if ($order->pay_status == PayEnum::ISPAID) {
                throw new \Exception('订单已支付，请勿重复操作');
            }

            $payWay = intval($params['pay_way']);
            $terminal = intval($params['terminal'] ?? 4);
            $redirectUrl = $params['redirect_url'] ?? '';

            // 构造支付所需的订单信息
            $orderData = [
                'sn'           => $order->order_sn,
                'order_amount' => $order->order_amount,
            ];

            $result = PaymentLogic::pay($payWay, 'verify_order', $orderData, $terminal, $redirectUrl);
            if (false === $result) {
                throw new \Exception(PaymentLogic::getError());
            }

            return $result;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 主动查询支付宝确认支付状态，如果已支付则触发回调处理
     * @param VerifyOrder $order
     * @return bool 是否确认已支付并处理成功
     */
    private static function checkAndProcessAlipay(VerifyOrder $order): bool
    {
        try {
            if ($order->pay_status == PayEnum::ISPAID) {
                return true;
            }
            // 仅支付宝支付的订单才主动查询
            if ($order->pay_way != PayEnum::ALI_PAY) {
                return false;
            }

            $aliPayService = new AliPayService();
            $result = $aliPayService->checkPay($order->order_sn);

            Log::write('主动查询支付宝状态 order_sn=' . $order->order_sn . ' tradeStatus=' . ($result->tradeStatus ?? 'null') . ' tradeNo=' . ($result->tradeNo ?? 'null'));

            // 支付宝返回 TRADE_SUCCESS 或 TRADE_FINISHED 表示已支付
            if (in_array($result->tradeStatus, ['TRADE_SUCCESS', 'TRADE_FINISHED'])) {
                $extra = ['transaction_id' => $result->tradeNo ?? ''];
                PayNotifyLogic::handle('verify_order', $order->order_sn, $extra);
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::write('主动查询支付宝状态失败 order_sn=' . $order->order_sn . ' error=' . $e->getMessage() . ' file=' . $e->getFile() . ' line=' . $e->getLine());
            return false;
        }
    }

    /**
     * @notes 订单详情（通过订单编号查询）
     * @param array $params
     * @return array|false
     */
    public static function detail(array $params)
    {
        try {
            $order = VerifyOrder::where('order_sn', $params['order_sn'])->findOrEmpty();

            if ($order->isEmpty()) {
                throw new \Exception('订单不存在');
            }

            // 如果订单未支付，主动查询支付宝确认真实状态
            if ($order->pay_status != PayEnum::ISPAID && $order->pay_way == PayEnum::ALI_PAY) {
                if (self::checkAndProcessAlipay($order)) {
                    // 重新加载订单数据
                    $order = VerifyOrder::where('order_sn', $params['order_sn'])->findOrEmpty();
                }
            }

            $payTime = empty($order->pay_time) ? '' : (is_numeric($order->pay_time) ? date('Y-m-d H:i:s', intval($order->pay_time)) : $order->pay_time);
            $package = Package::where('id', $order->package_id)->findOrEmpty();
            $packageInfo = $package->isEmpty() ? null : [
                'name'       => $package->name,
                'price'      => $package->price,
                'auth_type'  => $package->auth_type,
                'auth_scope' => $package->auth_scope,
            ];

            // 获取授权记录信息（如果已生成）
            $authRecord = null;
            if ($order->record_id > 0) {
                $record = \app\common\model\verify\AuthorizationRecord::where('id', $order->record_id)->findOrEmpty();
                if (!$record->isEmpty()) {
                    $authStartTime = $record->auth_start_time;
                    $authEndTime = $record->auth_end_time;
                    $authRecord = [
                        'auth_no'      => $record->auth_no,
                        'product_name' => $record->product_name,
                        'auth_subject' => $record->auth_subject,
                        'auth_status'  => $record->auth_status,
                        'auth_start_time' => empty($authStartTime) ? '' : (is_numeric($authStartTime) ? date('Y-m-d', intval($authStartTime)) : $authStartTime),
                        'auth_end_time'   => empty($authEndTime) ? '永久' : (is_numeric($authEndTime) ? date('Y-m-d', intval($authEndTime)) : $authEndTime),
                    ];
                }
            }

            $createTime = $order->create_time;

            return [
                'order_id'      => $order->id,
                'order_sn'      => $order->order_sn,
                'order_amount'  => $order->order_amount,
                'order_status'  => $order->order_status,
                'pay_status'    => $order->pay_status,
                'pay_time'      => $payTime,
                'reject_reason' => $order->reject_reason ?? '',
                'contact_name'  => $order->contact_name,
                'create_time'   => is_numeric($createTime) ? date('Y-m-d H:i:s', intval($createTime)) : ($createTime ?: ''),
                'package'       => $packageInfo,
                'auth_record'   => $authRecord,
            ];
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 确认支付宝支付（同步跳转回来后主动查询确认）
     * @param string $orderSn
     * @param string $tradeNo
     * @return array|false
     */
    public static function confirmAlipayPayment(string $orderSn, string $tradeNo = '')
    {
        try {
            $order = VerifyOrder::where('order_sn', $orderSn)->findOrEmpty();
            if ($order->isEmpty()) {
                throw new \Exception('订单不存在');
            }

            // 已支付直接返回
            if ($order->pay_status == PayEnum::ISPAID) {
                return ['pay_status' => 1, 'order_status' => $order->order_status, 'message' => '订单已支付'];
            }

            // 主动查询支付宝
            $confirmed = self::checkAndProcessAlipay($order);

            if ($confirmed) {
                $order = VerifyOrder::where('order_sn', $orderSn)->findOrEmpty();
                return ['pay_status' => 1, 'order_status' => $order->order_status, 'message' => '支付确认成功'];
            }

            // 如果主动查询也失败了，但前端传了 trade_no，说明支付宝确实跳转回来了
            // 直接通过 PayNotifyLogic 处理
            if (!empty($tradeNo)) {
                Log::write('支付宝主动查询失败，使用同步回调参数处理 order_sn=' . $orderSn . ' trade_no=' . $tradeNo);
                $extra = ['transaction_id' => $tradeNo];
                PayNotifyLogic::handle('verify_order', $orderSn, $extra);
                $order = VerifyOrder::where('order_sn', $orderSn)->findOrEmpty();
                return ['pay_status' => $order->pay_status, 'order_status' => $order->order_status, 'message' => '支付处理完成'];
            }

            return ['pay_status' => 0, 'order_status' => $order->order_status, 'message' => '支付未确认'];
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 查询支付状态
     * @param array $params
     * @return array|false
     */
    public static function payStatus(array $params)
    {
        try {
            $order = VerifyOrder::where('id', $params['order_id'])->findOrEmpty();

            if ($order->isEmpty()) {
                throw new \Exception('订单不存在');
            }

            // 如果订单未支付，主动查询支付宝确认真实状态
            if ($order->pay_status != PayEnum::ISPAID && $order->pay_way == PayEnum::ALI_PAY) {
                if (self::checkAndProcessAlipay($order)) {
                    $order = VerifyOrder::where('id', $params['order_id'])->findOrEmpty();
                }
            }

            $payTime = empty($order->pay_time) ? '' : (is_numeric($order->pay_time) ? date('Y-m-d H:i:s', intval($order->pay_time)) : $order->pay_time);

            return [
                'pay_status'   => $order->pay_status,
                'order_status' => $order->order_status,
                'pay_time'     => $payTime,
                'order_sn'     => $order->order_sn,
                'order_amount' => $order->order_amount,
            ];
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }
}
