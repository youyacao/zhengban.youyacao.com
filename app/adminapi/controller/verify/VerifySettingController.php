<?php

namespace app\adminapi\controller\verify;

use app\adminapi\controller\BaseAdminController;
use app\adminapi\logic\verify\VerifySettingLogic;

/**
 * 授权验证系统设置控制器
 * Class VerifySettingController
 * @package app\adminapi\controller\verify
 */
class VerifySettingController extends BaseAdminController
{
    /**
     * @notes 获取系统设置
     * @return \think\response\Json
     */
    public function getConfig()
    {
        $result = VerifySettingLogic::getConfig();
        return $this->data($result);
    }

    /**
     * @notes 保存系统设置
     * @return \think\response\Json
     */
    public function setConfig()
    {
        $params = $this->request->post();
        $result = VerifySettingLogic::setConfig($params);
        if (false === $result) {
            return $this->fail(VerifySettingLogic::getError() ?: '操作失败');
        }
        return $this->success('设置成功', [], 1, 1);
    }
}
