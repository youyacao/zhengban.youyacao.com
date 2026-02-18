<?php

namespace app\api\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\Announcement;

/**
 * 客户端公告逻辑
 * Class AnnouncementLogic
 * @package app\api\logic\verify
 */
class AnnouncementLogic extends BaseLogic
{
    /**
     * @notes 公告列表（仅展示已发布公告，置顶优先+时间倒序）
     * @param int $page 页码
     * @param int $pageSize 每页条数
     * @param int $type 公告类型（0=全部）
     * @return array
     */
    public static function lists(int $page = 1, int $pageSize = 15, int $type = 0): array
    {
        $where = [
            ['is_show', '=', 1],
        ];

        // 按类型筛选
        if (!empty($type)) {
            $where[] = ['type', '=', $type];
        }

        $count = Announcement::where($where)->count();

        $lists = Announcement::where($where)
            ->field('id, title, type, is_top, create_time')
            ->order(['is_top' => 'desc', 'create_time' => 'desc'])
            ->page($page, $pageSize)
            ->select()
            ->toArray();

        return [
            'count' => $count,
            'page_no' => $page,
            'page_size' => $pageSize,
            'lists' => $lists,
        ];
    }

    /**
     * @notes 公告详情（仅展示已发布公告）
     * @param int $id
     * @return array|false
     */
    public static function detail(int $id)
    {
        try {
            $announcement = Announcement::where('id', $id)
                ->where('is_show', 1)
                ->findOrEmpty();

            if ($announcement->isEmpty()) {
                self::setError('公告不存在');
                return false;
            }

            return $announcement->toArray();
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }
}
