<?php

namespace app\common\enum\verify;

/**
 * 字段类型枚举
 * Class FieldTypeEnum
 * @package app\common\enum\verify
 */
class FieldTypeEnum
{
    const URL = 'url';
    const STRING = 'string';
    const NUMBER = 'number';
    const DATE = 'date';
    const RADIO = 'radio';
    const CHECKBOX = 'checkbox';
    const IMAGE = 'image';
    const FILE = 'file';

    /**
     * @notes 获取字段类型描述
     * @param bool $value
     * @return string|string[]
     */
    public static function getDesc($value = true)
    {
        $data = [
            self::URL      => 'URL',
            self::STRING   => '字符串',
            self::NUMBER   => '数字',
            self::DATE     => '日期',
            self::RADIO    => '单选',
            self::CHECKBOX => '多选',
            self::IMAGE    => '图片',
            self::FILE     => '文件',
        ];
        if ($value === true) {
            return $data;
        }
        return $data[$value] ?? '';
    }
}
