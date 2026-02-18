<?php

namespace app\adminapi\lists\verify;

use app\adminapi\lists\BaseAdminDataLists;
use app\common\lists\ListsSearchInterface;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\FieldValue;
use app\common\model\verify\FieldTemplate;
use app\common\enum\verify\AuthorizationStatusEnum;

/**
 * 授权记录列表
 * Class AuthorizationLists
 * @package app\adminapi\lists\verify
 */
class AuthorizationLists extends BaseAdminDataLists implements ListsSearchInterface
{
    /**
     * @notes 设置搜索条件
     * @return array
     */
    public function setSearch(): array
    {
        return [
            '%like%' => ['product_name', 'auth_subject', 'auth_no'],
            '=' => ['auth_status', 'series_id'],
        ];
    }

    /**
     * @notes 获取授权记录列表
     * @return array
     */
    public function lists(): array
    {
        $lists = AuthorizationRecord::where($this->searchWhere)
            ->limit($this->limitOffset, $this->limitLength)
            ->order(['id' => 'desc'])
            ->select()
            ->toArray();

        // 附加产品系列名称和授权状态描述
        $seriesIds = array_unique(array_column($lists, 'series_id'));
        $seriesNames = [];
        if (!empty($seriesIds)) {
            $seriesNames = \app\common\model\verify\ProductSeries::whereIn('id', $seriesIds)
                ->column('name', 'id');
        }

        foreach ($lists as &$item) {
            $item['series_name'] = $seriesNames[$item['series_id']] ?? '';
            $item['auth_status_desc'] = AuthorizationStatusEnum::getDesc($item['auth_status']);
        }

        return $lists;
    }

    /**
     * @notes 获取数量
     * @return int
     */
    public function count(): int
    {
        return AuthorizationRecord::where($this->searchWhere)->count();
    }
}
