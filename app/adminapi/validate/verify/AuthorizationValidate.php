<?php

namespace app\adminapi\validate\verify;

use app\common\validate\BaseValidate;
use app\common\model\verify\AuthorizationRecord;

/**
 * 授权记录管理验证
 * Class AuthorizationValidate
 * @package app\adminapi\validate\verify
 */
class AuthorizationValidate extends BaseValidate
{
    protected $rule = [
        'id' => 'require|checkAuthorizationRecord',
        'series_id' => 'require|integer',
        'product_name' => 'require|length:1,100',
        'auth_subject' => 'length:0,200',
        'domain' => 'length:0,200',
        'company_name' => 'length:0,200',
        'person_name' => 'length:0,100',
        'brand_name' => 'length:0,100',
        'auth_status' => 'require|in:1,2,3,4',
        'auth_start_time' => 'require|integer',
        'auth_end_time' => 'integer',
        'remark' => 'length:0,500',
    ];

    protected $message = [
        'id.require' => '授权记录id不能为空',
        'series_id.require' => '产品系列不能为空',
        'series_id.integer' => '产品系列参数错误',
        'product_name.require' => '授权产品名称不能为空',
        'product_name.length' => '授权产品名称长度须在1-100位字符',
        'auth_subject.length' => '授权主体长度须在0-200位字符',
        'domain.length' => '绑定域名长度须在0-200位字符',
        'company_name.length' => '企业名长度须在0-200位字符',
        'person_name.length' => '个人名长度须在0-100位字符',
        'brand_name.length' => '品牌名长度须在0-100位字符',
        'auth_status.require' => '授权状态不能为空',
        'auth_status.in' => '授权状态值错误',
        'auth_start_time.require' => '授权开始时间不能为空',
        'auth_start_time.integer' => '授权开始时间参数错误',
        'auth_end_time.integer' => '授权结束时间参数错误',
        'remark.length' => '备注长度须在0-500位字符',
    ];

    public function sceneAdd()
    {
        return $this->remove('id', 'require|checkAuthorizationRecord');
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

    /**
     * @notes 检查授权记录是否存在
     * @param $value
     * @return bool|string
     */
    public function checkAuthorizationRecord($value)
    {
        $record = AuthorizationRecord::findOrEmpty($value);
        if ($record->isEmpty()) {
            return '授权记录不存在';
        }
        return true;
    }
}
