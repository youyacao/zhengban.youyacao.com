<?php

namespace app\adminapi\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\Announcement;
use think\facade\Db;

/**
 * 公告管理逻辑
 * Class AnnouncementLogic
 * @package app\adminapi\logic\verify
 */
class AnnouncementLogic extends BaseLogic
{
    /**
     * @notes 添加公告
     * @param array $params
     * @return bool
     */
    public static function add(array $params): bool
    {
        Db::startTrans();
        try {
            Announcement::create([
                'title' => $params['title'],
                'type' => $params['type'] ?? 1,
                'content' => $params['content'] ?? '',
                'is_top' => $params['is_top'] ?? 0,
                'is_show' => $params['is_show'] ?? 1,
                'sort' => $params['sort'] ?? 0,
            ]);
            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 编辑公告
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        Db::startTrans();
        try {
            Announcement::update([
                'id' => $params['id'],
                'title' => $params['title'],
                'type' => $params['type'] ?? 1,
                'content' => $params['content'] ?? '',
                'is_top' => $params['is_top'] ?? 0,
                'is_show' => $params['is_show'] ?? 1,
                'sort' => $params['sort'] ?? 0,
            ]);
            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 删除公告
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        try {
            Announcement::destroy($params['id']);
            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 公告详情
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        return Announcement::findOrEmpty($params['id'])->toArray();
    }

    /**
     * @notes 更改发布状态
     * @param array $params
     * @return bool
     */
    public static function updateStatus(array $params): bool
    {
        try {
            Announcement::update([
                'id' => $params['id'],
                'is_show' => $params['is_show'],
            ]);
            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 设置置顶
     * @param array $params
     * @return bool
     */
    public static function setTop(array $params): bool
    {
        try {
            Announcement::update([
                'id' => $params['id'],
                'is_top' => $params['is_top'],
            ]);
            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }
}
