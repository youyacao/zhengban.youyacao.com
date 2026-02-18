<?php

namespace app\common\enum\verify;

/**
 * 授权状态枚举
 * Class AuthorizationStatusEnum
 * @package app\common\enum\verify
 */
class AuthorizationStatusEnum
{
    const NORMAL = 1;       // 正常
    const EXPIRED = 2;      // 过期
    const REVOKED = 3;      // 撤销
    const MIGRATING = 4;    // 迁移中

    /**
     * @notes 获取授权状态描述
     * @param bool $value
     * @return string|string[]
     */
    public static function getDesc($value = true)
    {
        $data = [
            self::NORMAL    => '正常',
            self::EXPIRED   => '过期',
            self::REVOKED   => '撤销',
            self::MIGRATING => '迁移中',
        ];
        if ($value === true) {
            return $data;
        }
        return $data[$value] ?? '';
    }
}
