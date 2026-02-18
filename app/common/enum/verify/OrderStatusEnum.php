<?php

namespace app\common\enum\verify;

/**
 * 订单状态枚举
 * Class OrderStatusEnum
 * @package app\common\enum\verify
 */
class OrderStatusEnum
{
    const PENDING_PAY = 0;          // 待支付
    const PAID_PENDING_REVIEW = 1;  // 已支付待审核
    const COMPLETED = 2;            // 已完成
    const REJECTED = 3;             // 已拒绝
    const CANCELLED = 4;            // 已取消

    /**
     * @notes 获取订单状态描述
     * @param bool $value
     * @return string|string[]
     */
    public static function getDesc($value = true)
    {
        $data = [
            self::PENDING_PAY         => '待支付',
            self::PAID_PENDING_REVIEW => '已支付待审核',
            self::COMPLETED           => '已完成',
            self::REJECTED            => '已拒绝',
            self::CANCELLED           => '已取消',
        ];
        if ($value === true) {
            return $data;
        }
        return $data[$value] ?? '';
    }
}
