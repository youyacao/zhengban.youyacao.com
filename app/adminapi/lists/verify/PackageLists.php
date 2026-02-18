<?php

namespace app\adminapi\lists\verify;

use app\adminapi\lists\BaseAdminDataLists;
use app\common\lists\ListsSearchInterface;
use app\common\lists\ListsSortInterface;
use app\common\model\verify\Package;

/**
 * 套餐列表
 * Class PackageLists
 * @package app\adminapi\lists\verify
 */
class PackageLists extends BaseAdminDataLists implements ListsSearchInterface, ListsSortInterface
{
    /**
     * @notes 设置搜索条件
     * @return array
     */
    public function setSearch(): array
    {
        return [
            '%like%' => ['name'],
            '=' => ['series_id', 'is_show'],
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
        return ['sort' => 'desc', 'id' => 'desc'];
    }

    /**
     * @notes 获取套餐列表
     * @return array
     */
    public function lists(): array
    {
        $lists = Package::where($this->searchWhere)
            ->limit($this->limitOffset, $this->limitLength)
            ->order($this->sortOrder)
            ->select()
            ->toArray();

        // 附加产品系列名称
        $seriesIds = array_unique(array_column($lists, 'series_id'));
        if (!empty($seriesIds)) {
            $seriesNames = \app\common\model\verify\ProductSeries::whereIn('id', $seriesIds)
                ->column('name', 'id');
            foreach ($lists as &$item) {
                $item['series_name'] = $seriesNames[$item['series_id']] ?? '';
            }
        }

        return $lists;
    }

    /**
     * @notes 获取数量
     * @return int
     */
    public function count(): int
    {
        return Package::where($this->searchWhere)->count();
    }
}
