<?php

namespace app\common\enum\verify;

/**
 * 公告类型枚举
 * Class AnnouncementTypeEnum
 * @package app\common\enum\verify
 */
class AnnouncementTypeEnum
{
    const SYSTEM = 1;           // 系统公告
    const SECURITY = 2;         // 安全通告
    const VERSION_UPDATE = 3;   // 版本更新
    const AFTER_SALES = 4;     // 售后政策

    /**
     * @notes 获取公告类型描述
     * @param bool $value
     * @return string|string[]
     */
    public static function getDesc($value = true)
    {
        $data = [
            self::SYSTEM         => '系统公告',
            self::SECURITY       => '安全通告',
            self::VERSION_UPDATE => '版本更新',
            self::AFTER_SALES    => '售后政策',
        ];
        if ($value === true) {
            return $data;
        }
        return $data[$value] ?? '';
    }
}
