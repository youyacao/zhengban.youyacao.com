<?php

namespace app\adminapi\controller\verify;

use app\adminapi\controller\BaseAdminController;
use app\adminapi\logic\verify\VerifyWorkbenchLogic;

/**
 * 仪表盘控制器
 * Class VerifyWorkbenchController
 * @package app\adminapi\controller\verify
 */
class VerifyWorkbenchController extends BaseAdminController
{
    /**
     * @notes 仪表盘数据
     * @return \think\response\Json
     */
    public function index()
    {
        $result = VerifyWorkbenchLogic::index();
        return $this->data($result);
    }
}
