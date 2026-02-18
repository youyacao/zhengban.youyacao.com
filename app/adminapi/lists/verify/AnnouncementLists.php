<?php

namespace app\adminapi\lists\verify;

use app\adminapi\lists\BaseAdminDataLists;
use app\common\enum\verify\AnnouncementTypeEnum;
use app\common\lists\ListsSearchInterface;
use app\common\lists\ListsSortInterface;
use app\common\model\verify\Announcement;

/**
 * 公告列表
 * Class AnnouncementLists
 * @package app\adminapi\lists\verify
 */
class AnnouncementLists extends BaseAdminDataLists implements ListsSearchInterface, ListsSortInterface
{
    /**
     * @notes 设置搜索条件
     * @return array
     */
    public function setSearch(): array
    {
        return [
            '%like%' => ['title'],
            '=' => ['type', 'is_show', 'is_top'],
        ];
    }

    /**
     * @notes 设置支持排序字段
     * @return array
     */
    public function setSortFields(): array
    {
        return ['create_time' => 'create_time', 'id' => 'id', 'sort' => 'sort'];
    }

    /**
     * @notes 设置默认排序
     * @return array
     */
    public function setDefaultOrder(): array
    {
        return ['is_top' => 'desc', 'sort' => 'desc', 'id' => 'desc'];
    }

    /**
     * @notes 获取公告列表
     * @return array
     */
    public function lists(): array
    {
        $lists = Announcement::where($this->searchWhere)
            ->limit($this->limitOffset, $this->limitLength)
            ->order($this->sortOrder)
            ->select()
            ->toArray();

        foreach ($lists as &$item) {
            $item['type_desc'] = AnnouncementTypeEnum::getDesc($item['type']);
        }

        return $lists;
    }

    /**
     * @notes 获取数量
     * @return int
     */
    public function count(): int
    {
        return Announcement::where($this->searchWhere)->count();
    }
}
