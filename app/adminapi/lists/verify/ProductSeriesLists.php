<?php

namespace app\adminapi\lists\verify;

use app\adminapi\lists\BaseAdminDataLists;
use app\common\lists\ListsSearchInterface;
use app\common\lists\ListsSortInterface;
use app\common\model\verify\ProductSeries;

/**
 * 产品系列列表
 * Class ProductSeriesLists
 * @package app\adminapi\lists\verify
 */
class ProductSeriesLists extends BaseAdminDataLists implements ListsSearchInterface, ListsSortInterface
{
    /**
     * @notes 设置搜索条件
     * @return array
     */
    public function setSearch(): array
    {
        return [
            '%like%' => ['name'],
            '=' => ['is_show'],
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
     * @notes 获取产品系列列表
     * @return array
     */
    public function lists(): array
    {
        return ProductSeries::where($this->searchWhere)
            ->limit($this->limitOffset, $this->limitLength)
            ->order($this->sortOrder)
            ->select()
            ->toArray();
    }

    /**
     * @notes 获取数量
     * @return int
     */
    public function count(): int
    {
        return ProductSeries::where($this->searchWhere)->count();
    }
}
