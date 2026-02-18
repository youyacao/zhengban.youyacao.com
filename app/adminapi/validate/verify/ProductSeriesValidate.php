<?php

namespace app\adminapi\validate\verify;

use app\common\validate\BaseValidate;
use app\common\model\verify\ProductSeries;

/**
 * 产品系列管理验证
 * Class ProductSeriesValidate
 * @package app\adminapi\validate\verify
 */
class ProductSeriesValidate extends BaseValidate
{
    protected $rule = [
        'id' => 'require|checkProductSeries',
        'name' => 'require|length:1,200',
        'description' => 'length:0,500',
        'image' => 'length:0,500',
        'is_show' => 'in:0,1',
        'sort' => 'integer|egt:0',
    ];

    protected $message = [
        'id.require' => '产品系列id不能为空',
        'name.require' => '产品系列名称不能为空',
        'name.length' => '产品系列名称长度须在1-200位字符',
        'description.length' => '产品系列简介长度不能超过500位字符',
        'image.length' => '封面图地址长度不能超过500位字符',
        'is_show.in' => '上下架状态值错误',
        'sort.integer' => '排序值须为整数',
        'sort.egt' => '排序值须大于等于0',
    ];

    public function sceneAdd()
    {
        return $this->remove('id', 'require|checkProductSeries');
    }

    public function sceneEdit()
    {
        return $this;
    }

    public function sceneDetail()
    {
        return $this->only(['id']);
    }

    public function sceneDelete()
    {
        return $this->only(['id']);
    }

    public function sceneStatus()
    {
        return $this->only(['id', 'is_show']);
    }

    /**
     * @notes 检查产品系列是否存在
     * @param $value
     * @return bool|string
     */
    public function checkProductSeries($value)
    {
        $productSeries = ProductSeries::findOrEmpty($value);
        if ($productSeries->isEmpty()) {
            return '产品系列不存在';
        }
        return true;
    }
}
