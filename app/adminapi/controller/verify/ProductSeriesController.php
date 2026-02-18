<?php

namespace app\adminapi\controller\verify;

use app\adminapi\controller\BaseAdminController;
use app\adminapi\lists\verify\ProductSeriesLists;
use app\adminapi\logic\verify\ProductSeriesLogic;
use app\adminapi\validate\verify\ProductSeriesValidate;

/**
 * 产品系列管理控制器
 * Class ProductSeriesController
 * @package app\adminapi\controller\verify
 */
class ProductSeriesController extends BaseAdminController
{
    /**
     * @notes 产品系列列表
     * @return \think\response\Json
     */
    public function lists()
    {
        return $this->dataLists(new ProductSeriesLists());
    }

    /**
     * @notes 添加产品系列
     * @return \think\response\Json
     */
    public function add()
    {
        $params = (new ProductSeriesValidate())->post()->goCheck('add');
        $result = ProductSeriesLogic::add($params);
        if (true === $result) {
            return $this->success('添加成功', [], 1, 1);
        }
        return $this->fail(ProductSeriesLogic::getError());
    }

    /**
     * @notes 编辑产品系列
     * @return \think\response\Json
     */
    public function edit()
    {
        $params = (new ProductSeriesValidate())->post()->goCheck('edit');
        $result = ProductSeriesLogic::edit($params);
        if (true === $result) {
            return $this->success('编辑成功', [], 1, 1);
        }
        return $this->fail(ProductSeriesLogic::getError());
    }

    /**
     * @notes 删除产品系列
     * @return \think\response\Json
     */
    public function delete()
    {
        $params = (new ProductSeriesValidate())->post()->goCheck('delete');
        $result = ProductSeriesLogic::delete($params);
        if (true === $result) {
            return $this->success('删除成功', [], 1, 1);
        }
        return $this->fail(ProductSeriesLogic::getError());
    }

    /**
     * @notes 产品系列详情
     * @return \think\response\Json
     */
    public function detail()
    {
        $params = (new ProductSeriesValidate())->goCheck('detail');
        $result = ProductSeriesLogic::detail($params);
        return $this->data($result);
    }

    /**
     * @notes 更改上下架状态
     * @return \think\response\Json
     */
    public function updateStatus()
    {
        $params = (new ProductSeriesValidate())->post()->goCheck('status');
        $result = ProductSeriesLogic::updateStatus($params);
        if (true === $result) {
            return $this->success('修改成功', [], 1, 1);
        }
        return $this->fail(ProductSeriesLogic::getError());
    }
}
