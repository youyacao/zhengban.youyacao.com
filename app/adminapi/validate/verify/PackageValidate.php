<?php

namespace app\adminapi\validate\verify;

use app\common\validate\BaseValidate;
use app\common\model\verify\Package;

/**
 * 套餐管理验证
 * Class PackageValidate
 * @package app\adminapi\validate\verify
 */
class PackageValidate extends BaseValidate
{
    protected $rule = [
        'id' => 'require|checkPackage',
        'series_id' => 'require|integer',
        'name' => 'require|length:1,100',
        'price' => 'require|float|egt:0',
        'auth_type' => 'length:0,50',
        'auth_scope' => 'length:0,200',
        'description' => 'max:500',
        'is_show' => 'in:0,1',
        'sort' => 'integer|egt:0',
    ];

    protected $message = [
        'id.require' => '套餐id不能为空',
        'series_id.require' => '产品系列不能为空',
        'series_id.integer' => '产品系列参数错误',
        'name.require' => '套餐名称不能为空',
        'name.length' => '套餐名称长度须在1-100位字符',
        'price.require' => '套餐价格不能为空',
        'price.float' => '套餐价格须为数字',
        'price.egt' => '套餐价格须大于等于0',
        'auth_type.length' => '授权类型长度不能超过50位字符',
        'auth_scope.length' => '授权范围长度不能超过200位字符',
        'is_show.in' => '上下架状态值错误',
        'sort.integer' => '排序值须为整数',
        'sort.egt' => '排序值须大于等于0',
    ];

    public function sceneAdd()
    {
        return $this->remove('id', 'require|checkPackage');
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
     * @notes 检查套餐是否存在
     * @param $value
     * @return bool|string
     */
    public function checkPackage($value)
    {
        $package = Package::findOrEmpty($value);
        if ($package->isEmpty()) {
            return '套餐不存在';
        }
        return true;
    }
}
