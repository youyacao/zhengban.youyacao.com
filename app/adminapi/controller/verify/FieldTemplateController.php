<?php

namespace app\adminapi\controller\verify;

use app\adminapi\controller\BaseAdminController;
use app\adminapi\lists\verify\FieldTemplateLists;
use app\adminapi\logic\verify\FieldTemplateLogic;
use app\adminapi\validate\verify\FieldTemplateValidate;

/**
 * 字段模板管理控制器
 * Class FieldTemplateController
 * @package app\adminapi\controller\verify
 */
class FieldTemplateController extends BaseAdminController
{
    /**
     * @notes 字段模板列表
     * @return \think\response\Json
     */
    public function lists()
    {
        return $this->dataLists(new FieldTemplateLists());
    }

    /**
     * @notes 添加字段模板
     * @return \think\response\Json
     */
    public function add()
    {
        $params = (new FieldTemplateValidate())->post()->goCheck('add');
        $result = FieldTemplateLogic::add($params);
        if (true === $result) {
            return $this->success('添加成功', [], 1, 1);
        }
        return $this->fail(FieldTemplateLogic::getError());
    }

    /**
     * @notes 编辑字段模板
     * @return \think\response\Json
     */
    public function edit()
    {
        $params = (new FieldTemplateValidate())->post()->goCheck('edit');
        $result = FieldTemplateLogic::edit($params);
        if (true === $result) {
            return $this->success('编辑成功', [], 1, 1);
        }
        return $this->fail(FieldTemplateLogic::getError());
    }

    /**
     * @notes 删除字段模板
     * @return \think\response\Json
     */
    public function delete()
    {
        $params = (new FieldTemplateValidate())->post()->goCheck('delete');
        $result = FieldTemplateLogic::delete($params);
        if (true === $result) {
            return $this->success('删除成功', [], 1, 1);
        }
        return $this->fail(FieldTemplateLogic::getError());
    }

    /**
     * @notes 字段模板详情
     * @return \think\response\Json
     */
    public function detail()
    {
        $params = (new FieldTemplateValidate())->goCheck('detail');
        $result = FieldTemplateLogic::detail($params);
        return $this->data($result);
    }
}
