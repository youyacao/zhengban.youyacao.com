<?php

namespace app\common\enum\verify;

/**
 * 查询结果状态枚举
 * Class QueryResultEnum
 * @package app\common\enum\verify
 */
class QueryResultEnum
{
    const AUTHORIZED = 1;   // 正版授权
    const ABNORMAL = 2;     // 授权异常
    const NOT_FOUND = 3;    // 未查询到

    /**
     * @notes 获取查询结果状态描述
     * @param bool $value
     * @return string|string[]
     */
    public static function getDesc($value = true)
    {
        $data = [
            self::AUTHORIZED => '正版授权',
            self::ABNORMAL   => '授权异常',
            self::NOT_FOUND  => '未查询到',
        ];
        if ($value === true) {
            return $data;
        }
        return $data[$value] ?? '';
    }
}
