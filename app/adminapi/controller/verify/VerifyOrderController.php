<?php

namespace app\adminapi\controller\verify;

use app\adminapi\controller\BaseAdminController;
use app\adminapi\lists\verify\VerifyOrderLists;
use app\adminapi\logic\verify\VerifyOrderLogic;
use app\adminapi\validate\verify\VerifyOrderValidate;

/**
 * 订单管理控制器
 * Class VerifyOrderController
 * @package app\adminapi\controller\verify
 */
class VerifyOrderController extends BaseAdminController
{
    /**
     * @notes 订单列表
     * @return \think\response\Json
     */
    public function lists()
    {
        return $this->dataLists(new VerifyOrderLists());
    }

    /**
     * @notes 订单详情
     * @return \think\response\Json
     */
    public function detail()
    {
        $params = (new VerifyOrderValidate())->goCheck('detail');
        $result = VerifyOrderLogic::detail($params);
        return $this->data($result);
    }

    /**
     * @notes 订单审核（通过/拒绝）
     * @return \think\response\Json
     */
    public function audit()
    {
        $params = (new VerifyOrderValidate())->post()->goCheck('audit');
        $result = VerifyOrderLogic::audit($params);
        if (true === $result) {
            return $this->success('审核操作成功', [], 1, 1);
        }
        return $this->fail(VerifyOrderLogic::getError());
    }
}
