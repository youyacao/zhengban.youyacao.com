<?php

namespace app\adminapi\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\ProductSeries;
use think\facade\Db;

/**
 * 产品系列管理逻辑
 * Class ProductSeriesLogic
 * @package app\adminapi\logic\verify
 */
class ProductSeriesLogic extends BaseLogic
{
    /**
     * @notes 添加产品系列
     * @param array $params
     * @return bool
     */
    public static function add(array $params): bool
    {
        Db::startTrans();
        try {
            ProductSeries::create([
                'name' => $params['name'],
                'description' => $params['description'] ?? '',
                'image' => $params['image'] ?? '',
                'content' => $params['content'] ?? '',
                'sort' => $params['sort'] ?? 0,
                'is_show' => $params['is_show'] ?? 1,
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
     * @notes 编辑产品系列
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        Db::startTrans();
        try {
            ProductSeries::update([
                'id' => $params['id'],
                'name' => $params['name'],
                'description' => $params['description'] ?? '',
                'image' => $params['image'] ?? '',
                'content' => $params['content'] ?? '',
                'sort' => $params['sort'] ?? 0,
                'is_show' => $params['is_show'] ?? 1,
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
     * @notes 删除产品系列
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        try {
            ProductSeries::destroy($params['id']);
            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 产品系列详情
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        return ProductSeries::findOrEmpty($params['id'])->toArray();
    }

    /**
     * @notes 更改上下架状态
     * @param array $params
     * @return bool
     */
    public static function updateStatus(array $params): bool
    {
        try {
            ProductSeries::update([
                'id' => $params['id'],
                'is_show' => $params['is_show'],
            ]);
            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }
}
