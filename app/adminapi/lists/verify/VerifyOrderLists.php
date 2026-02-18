<?php

namespace app\adminapi\lists\verify;

use app\adminapi\lists\BaseAdminDataLists;
use app\common\lists\ListsSearchInterface;
use app\common\model\verify\VerifyOrder;
use app\common\enum\verify\OrderStatusEnum;

/**
 * 订单列表
 * Class VerifyOrderLists
 * @package app\adminapi\lists\verify
 */
class VerifyOrderLists extends BaseAdminDataLists implements ListsSearchInterface
{
    /**
     * @notes 设置搜索条件
     * @return array
     */
    public function setSearch(): array
    {
        return [
            '%like%' => ['order_sn', 'contact_name'],
            '=' => ['order_status', 'pay_way', 'series_id'],
        ];
    }

    /**
     * @notes 获取订单列表
     * @return array
     */
    public function lists(): array
    {
        $where = $this->searchWhere;

        // 日期范围筛选
        if (!empty($this->params['start_time']) && !empty($this->params['end_time'])) {
            $where[] = ['create_time', '>=', strtotime($this->params['start_time'])];
            $where[] = ['create_time', '<=', strtotime($this->params['end_time'])];
        }

        $lists = VerifyOrder::where($where)
            ->limit($this->limitOffset, $this->limitLength)
            ->order(['id' => 'desc'])
            ->select()
            ->toArray();

        // 附加关联名称和状态描述
        $seriesIds = array_unique(array_column($lists, 'series_id'));
        $packageIds = array_unique(array_column($lists, 'package_id'));
        $seriesNames = [];
        $packageNames = [];

        if (!empty($seriesIds)) {
            $seriesNames = \app\common\model\verify\ProductSeries::whereIn('id', $seriesIds)
                ->column('name', 'id');
        }
        if (!empty($packageIds)) {
            $packageNames = \app\common\model\verify\Package::whereIn('id', $packageIds)
                ->column('name', 'id');
        }

        foreach ($lists as &$item) {
            $item['series_name'] = $seriesNames[$item['series_id']] ?? '';
            $item['package_name'] = $packageNames[$item['package_id']] ?? '';
            $item['order_status_desc'] = OrderStatusEnum::getDesc($item['order_status']);
        }

        return $lists;
    }

    /**
     * @notes 获取数量
     * @return int
     */
    public function count(): int
    {
        $where = $this->searchWhere;

        // 日期范围筛选
        if (!empty($this->params['start_time']) && !empty($this->params['end_time'])) {
            $where[] = ['create_time', '>=', strtotime($this->params['start_time'])];
            $where[] = ['create_time', '<=', strtotime($this->params['end_time'])];
        }

        return VerifyOrder::where($where)->count();
    }
}
