<?php

namespace app\api\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\ProductSeries;
use app\common\model\verify\Package;
use app\common\model\verify\FieldTemplate;

/**
 * 客户端产品展示逻辑
 * Class ProductLogic
 * @package app\api\logic\verify
 */
class ProductLogic extends BaseLogic
{
    /**
     * @notes 产品系列列表（仅展示已上架产品，按排序升序+创建时间降序）
     * @param int $page 页码
     * @param int $pageSize 每页条数
     * @return array
     */
    public static function seriesList(int $page = 1, int $pageSize = 15): array
    {
        $where = [
            ['is_show', '=', 1],
        ];

        $count = ProductSeries::where($where)->count();

        $lists = ProductSeries::where($where)
            ->field('id, name, description, image, sort, create_time')
            ->order(['sort' => 'asc', 'create_time' => 'desc'])
            ->page($page, $pageSize)
            ->select()
            ->toArray();

        // 为每个产品系列附加价格范围
        foreach ($lists as &$item) {
            $prices = Package::where('series_id', $item['id'])
                ->where('is_show', 1)
                ->column('price');

            if (!empty($prices)) {
                $item['min_price'] = min($prices);
                $item['max_price'] = max($prices);
            } else {
                $item['min_price'] = 0;
                $item['max_price'] = 0;
            }
        }

        return [
            'count' => $count,
            'page_no' => $page,
            'page_size' => $pageSize,
            'lists' => $lists,
        ];
    }

    /**
     * @notes 产品详情（含已上架套餐列表）
     * @param int $id 产品系列ID
     * @return array|false
     */
    public static function detail(int $id)
    {
        try {
            $series = ProductSeries::where('id', $id)
                ->where('is_show', 1)
                ->findOrEmpty();

            if ($series->isEmpty()) {
                self::setError('产品不存在');
                return false;
            }

            $detail = $series->toArray();

            // 获取已上架的套餐列表，按排序升序+创建时间降序
            $detail['packages'] = Package::where('series_id', $id)
                ->where('is_show', 1)
                ->field('id, name, price, auth_type, auth_scope, description, sort, create_time')
                ->order(['sort' => 'asc', 'create_time' => 'desc'])
                ->select()
                ->toArray();

            return $detail;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 获取产品系列的字段模板列表
     * @param int $seriesId 产品系列ID
     * @return array|false
     */
    public static function fieldTemplates(int $seriesId)
    {
        try {
            $series = ProductSeries::where('id', $seriesId)
                ->where('is_show', 1)
                ->findOrEmpty();

            if ($series->isEmpty()) {
                self::setError('产品不存在');
                return false;
            }

            $templates = FieldTemplate::where('series_id', $seriesId)
                ->field('id, field_key, field_name, field_type, is_required, options, sort')
                ->order(['sort' => 'asc', 'id' => 'asc'])
                ->select()
                ->toArray();

            return $templates;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }
}
