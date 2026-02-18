<?php

namespace app\adminapi\controller\verify;

use app\adminapi\controller\BaseAdminController;
use app\adminapi\lists\verify\AuthorizationLists;
use app\adminapi\logic\verify\AuthorizationLogic;
use app\adminapi\validate\verify\AuthorizationValidate;

/**
 * 授权记录管理控制器
 * Class AuthorizationController
 * @package app\adminapi\controller\verify
 */
class AuthorizationController extends BaseAdminController
{
    /**
     * @notes 授权记录列表
     * @return \think\response\Json
     */
    public function lists()
    {
        return $this->dataLists(new AuthorizationLists());
    }

    /**
     * @notes 添加授权记录
     * @return \think\response\Json
     */
    public function add()
    {
        $params = (new AuthorizationValidate())->post()->goCheck('add');
        $params['field_values'] = $this->request->post('field_values/a', []);
        $result = AuthorizationLogic::add($params);
        if (true === $result) {
            return $this->success('添加成功', [], 1, 1);
        }
        return $this->fail(AuthorizationLogic::getError());
    }

    /**
     * @notes 编辑授权记录
     * @return \think\response\Json
     */
    public function edit()
    {
        $params = (new AuthorizationValidate())->post()->goCheck('edit');
        $params['field_values'] = $this->request->post('field_values/a', []);
        $result = AuthorizationLogic::edit($params);
        if (true === $result) {
            return $this->success('编辑成功', [], 1, 1);
        }
        return $this->fail(AuthorizationLogic::getError());
    }

    /**
     * @notes 删除授权记录
     * @return \think\response\Json
     */
    public function delete()
    {
        $params = (new AuthorizationValidate())->post()->goCheck('delete');
        $result = AuthorizationLogic::delete($params);
        if (true === $result) {
            return $this->success('删除成功', [], 1, 1);
        }
        return $this->fail(AuthorizationLogic::getError());
    }

    /**
     * @notes 授权记录详情
     * @return \think\response\Json
     */
    public function detail()
    {
        $params = (new AuthorizationValidate())->goCheck('detail');
        $result = AuthorizationLogic::detail($params);
        return $this->data($result);
    }

    /**
     * @notes 批量导入授权记录（存根）
     * @return \think\response\Json
     */
    public function import()
    {
        $params = $this->request->post();
        $result = AuthorizationLogic::import($params);
        if (true === $result) {
            return $this->success('导入成功', [], 1, 1);
        }
        return $this->fail(AuthorizationLogic::getError());
    }

    /**
     * @notes 批量导出授权记录（存根）
     * @return \think\response\Json
     */
    public function export()
    {
        $params = $this->request->get();
        $result = AuthorizationLogic::export($params);
        return $this->data($result);
    }
}
