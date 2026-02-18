<?php

namespace app\adminapi\validate\verify;

use app\common\validate\BaseValidate;
use app\common\model\verify\Announcement;

/**
 * 公告管理验证
 * Class AnnouncementValidate
 * @package app\adminapi\validate\verify
 */
class AnnouncementValidate extends BaseValidate
{
    protected $rule = [
        'id' => 'require|checkAnnouncement',
        'title' => 'require|length:1,200',
        'type' => 'in:1,2,3,4',
        'content' => 'require',
        'is_top' => 'in:0,1',
        'is_show' => 'in:0,1',
    ];

    protected $message = [
        'id.require' => '公告id不能为空',
        'title.require' => '公告标题不能为空',
        'title.length' => '公告标题长度须在1-200位字符',
        'type.in' => '公告类型值错误',
        'content.require' => '公告内容不能为空',
        'is_top.in' => '置顶状态值错误',
        'is_show.in' => '发布状态值错误',
    ];

    public function sceneAdd()
    {
        return $this->remove('id', 'require|checkAnnouncement');
    }

    public function sceneEdit()
    {
        return $this;
    }

    public function sceneDetail()
    {
        return $this->only(['id']);
    }

    public function sceneDelete()
    {
        return $this->only(['id']);
    }

    public function sceneStatus()
    {
        return $this->only(['id', 'is_show']);
    }

    public function sceneTop()
    {
        return $this->only(['id', 'is_top']);
    }

    /**
     * @notes 检查公告是否存在
     * @param $value
     * @return bool|string
     */
    public function checkAnnouncement($value)
    {
        $announcement = Announcement::findOrEmpty($value);
        if ($announcement->isEmpty()) {
            return '公告不存在';
        }
        return true;
    }
}
