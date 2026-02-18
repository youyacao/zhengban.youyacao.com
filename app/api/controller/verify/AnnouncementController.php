<?php

namespace app\api\controller\verify;

use app\api\controller\BaseApiController;
use app\api\logic\verify\AnnouncementLogic;
use think\response\Json;

/**
 * 客户端公告控制器（免登录）
 * Class AnnouncementController
 * @package app\api\controller\verify
 */
class AnnouncementController extends BaseApiController
{
    public array $notNeedLogin = ['lists', 'detail'];

    /**
     * @notes 公告列表（置顶优先+时间倒序，仅展示已发布公告）
     * @return Json
     */
    public function lists(): Json
    {
        $page = $this->request->get('page_no/d', 1);
        $pageSize = $this->request->get('page_size/d', 15);
        $type = $this->request->get('type/d', 0);

        $result = AnnouncementLogic::lists($page, $pageSize, $type);
        return $this->success('', $result);
    }

    /**
     * @notes 公告详情
     * @return Json
     */
    public function detail(): Json
    {
        $id = $this->request->get('id/d', 0);
        if (empty($id)) {
            return $this->fail('参数缺失');
        }

        $result = AnnouncementLogic::detail($id);
        if (false === $result) {
            return $this->fail(AnnouncementLogic::getError());
        }

        return $this->data($result);
    }
}
