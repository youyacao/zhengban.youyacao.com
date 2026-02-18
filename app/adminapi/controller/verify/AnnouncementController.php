<?php

namespace app\adminapi\controller\verify;

use app\adminapi\controller\BaseAdminController;
use app\adminapi\lists\verify\AnnouncementLists;
use app\adminapi\logic\verify\AnnouncementLogic;
use app\adminapi\validate\verify\AnnouncementValidate;

/**
 * 公告管理控制器
 * Class AnnouncementController
 * @package app\adminapi\controller\verify
 */
class AnnouncementController extends BaseAdminController
{
    /**
     * @notes 公告列表
     * @return \think\response\Json
     */
    public function lists()
    {
        return $this->dataLists(new AnnouncementLists());
    }

    /**
     * @notes 添加公告
     * @return \think\response\Json
     */
    public function add()
    {
        $params = (new AnnouncementValidate())->post()->goCheck('add');
        $result = AnnouncementLogic::add($params);
        if (true === $result) {
            return $this->success('添加成功', [], 1, 1);
        }
        return $this->fail(AnnouncementLogic::getError());
    }

    /**
     * @notes 编辑公告
     * @return \think\response\Json
     */
    public function edit()
    {
        $params = (new AnnouncementValidate())->post()->goCheck('edit');
        $result = AnnouncementLogic::edit($params);
        if (true === $result) {
            return $this->success('编辑成功', [], 1, 1);
        }
        return $this->fail(AnnouncementLogic::getError());
    }

    /**
     * @notes 删除公告
     * @return \think\response\Json
     */
    public function delete()
    {
        $params = (new AnnouncementValidate())->post()->goCheck('delete');
        $result = AnnouncementLogic::delete($params);
        if (true === $result) {
            return $this->success('删除成功', [], 1, 1);
        }
        return $this->fail(AnnouncementLogic::getError());
    }

    /**
     * @notes 公告详情
     * @return \think\response\Json
     */
    public function detail()
    {
        $params = (new AnnouncementValidate())->goCheck('detail');
        $result = AnnouncementLogic::detail($params);
        return $this->data($result);
    }

    /**
     * @notes 更改发布状态
     * @return \think\response\Json
     */
    public function updateStatus()
    {
        $params = (new AnnouncementValidate())->post()->goCheck('status');
        $result = AnnouncementLogic::updateStatus($params);
        if (true === $result) {
            return $this->success('修改成功', [], 1, 1);
        }
        return $this->fail(AnnouncementLogic::getError());
    }

    /**
     * @notes 设置置顶
     * @return \think\response\Json
     */
    public function setTop()
    {
        $params = (new AnnouncementValidate())->post()->goCheck('top');
        $result = AnnouncementLogic::setTop($params);
        if (true === $result) {
            return $this->success('设置成功', [], 1, 1);
        }
        return $this->fail(AnnouncementLogic::getError());
    }
}
