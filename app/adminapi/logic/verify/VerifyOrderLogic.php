<?php

namespace app\adminapi\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\VerifyOrder;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\FieldTemplate;
use app\common\model\verify\FieldValue;
use app\common\model\verify\Package;
use app\common\enum\verify\OrderStatusEnum;
use think\facade\Db;

/**
 * 订单管理逻辑
 * Class VerifyOrderLogic
 * @package app\adminapi\logic\verify
 */
class VerifyOrderLogic extends BaseLogic
{
    /**
     * @notes 订单详情
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $order = VerifyOrder::with(['package', 'series', 'authorizationRecord'])
            ->findOrEmpty($params['id']);

        $data = $order->toArray();
        // 附加关联名称，兼容前端字段
        $data['series_name'] = $data['series']['name'] ?? '';
        $data['package_name'] = $data['package']['name'] ?? '';

        return $data;
    }

    /**
     * @notes 订单审核
     * @param array $params
     * @return bool
     */
    public static function audit(array $params): bool
    {
        $order = VerifyOrder::findOrEmpty($params['id']);
        if ($order->isEmpty()) {
            self::setError('订单不存在');
            return false;
        }

        // 只有"已支付待审核"状态的订单才能审核
        if ($order->order_status != OrderStatusEnum::PAID_PENDING_REVIEW) {
            self::setError('当前订单状态不允许审核操作');
            return false;
        }

        if ($params['action'] === 'approve') {
            return self::approve($order);
        }

        if ($params['action'] === 'reject') {
            return self::reject($order, $params['reject_reason'] ?? '');
        }

        self::setError('无效的审核操作');
        return false;
    }

    /**
     * @notes 审核通过 - 生成授权记录
     * @param VerifyOrder $order
     * @return bool
     */
    private static function approve(VerifyOrder $order): bool
    {
        Db::startTrans();
        try {
            // 解析订单中的授权信息
            $authInfo = json_decode($order->auth_info, true) ?: [];

            // 获取套餐信息（用于产品名称）
            $package = Package::findOrEmpty($order->package_id);
            $productName = $package->isEmpty() ? '' : $package->name;

            // 获取该产品系列的字段模板
            $fieldTemplates = FieldTemplate::where('series_id', $order->series_id)
                ->select()
                ->toArray();

            // 构建 field_key => template 的映射
            $templateMap = [];
            foreach ($fieldTemplates as $tpl) {
                $templateMap[$tpl['field_key']] = $tpl;
            }

            // 生成授权编号
            $authNo = AuthorizationLogic::generateAuthNo();

            // 直接从 auth_info 中取系统固定字段（前端用固定 key 提交）
            $record = AuthorizationRecord::create([
                'series_id'       => $order->series_id,
                'auth_no'         => $authNo,
                'product_name'    => $productName,
                'auth_subject'    => $authInfo['auth_subject'] ?? ($order->contact_name ?: ''),
                'domain'          => $authInfo['domain'] ?? '',
                'company_name'    => $authInfo['company_name'] ?? '',
                'person_name'     => $authInfo['person_name'] ?? '',
                'brand_name'      => $authInfo['brand_name'] ?? '',
                'auth_status'     => 1, // 正常
                'auth_start_time' => time(),
                'auth_end_time'   => isset($authInfo['auth_end_time']) ? intval($authInfo['auth_end_time']) : 0,
                'remark'          => '订单审核通过自动生成，订单编号：' . $order->order_sn,
            ]);

            // 将动态字段模板的值写入 ls_field_value 表
            // 排除已映射到固定字段的 key
            $fixedKeys = ['auth_subject', 'domain', 'company_name', 'person_name', 'brand_name', 'product_name', 'auth_end_time'];
            $fieldValues = [];
            foreach ($authInfo as $key => $value) {
                if (in_array($key, $fixedKeys)) {
                    continue; // 已写入固定字段，跳过
                }
                if (isset($templateMap[$key])) {
                    $fieldValues[] = [
                        'record_id'   => $record->id,
                        'template_id' => $templateMap[$key]['id'],
                        'field_value' => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : strval($value),
                        'create_time' => time(),
                        'update_time' => time(),
                    ];
                }
            }
            if (!empty($fieldValues)) {
                (new FieldValue())->saveAll($fieldValues);
            }

            // 更新订单状态为已完成，关联授权记录
            VerifyOrder::update([
                'id'           => $order->id,
                'order_status' => OrderStatusEnum::COMPLETED,
                'record_id'    => $record->id,
            ]);

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 审核拒绝
     * @param VerifyOrder $order
     * @param string $rejectReason
     * @return bool
     */
    private static function reject(VerifyOrder $order, string $rejectReason): bool
    {
        try {
            VerifyOrder::update([
                'id' => $order->id,
                'order_status' => OrderStatusEnum::REJECTED,
                'reject_reason' => $rejectReason,
            ]);

            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }
}
