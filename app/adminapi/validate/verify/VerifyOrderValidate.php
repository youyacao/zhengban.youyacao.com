<?php

namespace app\adminapi\validate\verify;

use app\common\validate\BaseValidate;
use app\common\model\verify\VerifyOrder;

/**
 * 订单管理验证
 * Class VerifyOrderValidate
 * @package app\adminapi\validate\verify
 */
class VerifyOrderValidate extends BaseValidate
{
    protected $rule = [
        'id' => 'require|checkOrder',
        'action' => 'require|in:approve,reject',
        'reject_reason' => 'requireIf:action,reject|length:0,500',
    ];

    protected $message = [
        'id.require' => '订单id不能为空',
        'action.require' => '审核操作不能为空',
        'action.in' => '审核操作值错误',
        'reject_reason.requireIf' => '拒绝原因不能为空',
        'reject_reason.length' => '拒绝原因长度须在0-500位字符',
    ];

    public function sceneDetail()
    {
        return $this->only(['id']);
    }

    public function sceneAudit()
    {
        return $this->only(['id', 'action', 'reject_reason']);
    }

    /**
     * @notes 检查订单是否存在
     * @param $value
     * @return bool|string
     */
    public function checkOrder($value)
    {
        $order = VerifyOrder::findOrEmpty($value);
        if ($order->isEmpty()) {
            return '订单不存在';
        }
        return true;
    }
}
