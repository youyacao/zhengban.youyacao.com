<?php

namespace app\adminapi\lists\verify;

use app\adminapi\lists\BaseAdminDataLists;
use app\common\lists\ListsSearchInterface;
use app\common\model\verify\FieldTemplate;

/**
 * 字段模板列表
 * Class FieldTemplateLists
 * @package app\adminapi\lists\verify
 */
class FieldTemplateLists extends BaseAdminDataLists implements ListsSearchInterface
{
    /**
     * @notes 设置搜索条件
     * @return array
     */
    public function setSearch(): array
    {
        return [
            '%like%' => ['field_name'],
            '=' => ['series_id', 'field_type', 'is_queryable'],
        ];
    }

    /**
     * @notes 获取字段模板列表
     * @return array
     */
    public function lists(): array
    {
        $lists = FieldTemplate::where($this->searchWhere)
            ->limit($this->limitOffset, $this->limitLength)
            ->order(['sort' => 'desc', 'id' => 'desc'])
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
        return FieldTemplate::where($this->searchWhere)->count();
    }
}
