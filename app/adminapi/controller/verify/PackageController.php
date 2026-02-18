<?php

namespace app\adminapi\controller\verify;

use app\adminapi\controller\BaseAdminController;
use app\adminapi\lists\verify\PackageLists;
use app\adminapi\logic\verify\PackageLogic;
use app\adminapi\validate\verify\PackageValidate;

/**
 * 套餐管理控制器
 * Class PackageController
 * @package app\adminapi\controller\verify
 */
class PackageController extends BaseAdminController
{
    /**
     * @notes 套餐列表
     * @return \think\response\Json
     */
    public function lists()
    {
        return $this->dataLists(new PackageLists());
    }

    /**
     * @notes 添加套餐
     * @return \think\response\Json
     */
    public function add()
    {
        $params = (new PackageValidate())->post()->goCheck('add');
        $result = PackageLogic::add($params);
        if (true === $result) {
            return $this->success('添加成功', [], 1, 1);
        }
        return $this->fail(PackageLogic::getError());
    }

    /**
     * @notes 编辑套餐
     * @return \think\response\Json
     */
    public function edit()
    {
        $params = (new PackageValidate())->post()->goCheck('edit');
        $result = PackageLogic::edit($params);
        if (true === $result) {
            return $this->success('编辑成功', [], 1, 1);
        }
        return $this->fail(PackageLogic::getError());
    }

    /**
     * @notes 删除套餐
     * @return \think\response\Json
     */
    public function delete()
    {
        $params = (new PackageValidate())->post()->goCheck('delete');
        $result = PackageLogic::delete($params);
        if (true === $result) {
            return $this->success('删除成功', [], 1, 1);
        }
        return $this->fail(PackageLogic::getError());
    }

    /**
     * @notes 套餐详情
     * @return \think\response\Json
     */
    public function detail()
    {
        $params = (new PackageValidate())->goCheck('detail');
        $result = PackageLogic::detail($params);
        return $this->data($result);
    }

    /**
     * @notes 更改上下架状态
     * @return \think\response\Json
     */
    public function updateStatus()
    {
        $params = (new PackageValidate())->post()->goCheck('status');
        $result = PackageLogic::updateStatus($params);
        if (true === $result) {
            return $this->success('修改成功', [], 1, 1);
        }
        return $this->fail(PackageLogic::getError());
    }
}
