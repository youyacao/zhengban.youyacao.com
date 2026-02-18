<?php

namespace app\adminapi\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\Package;
use think\facade\Db;

/**
 * 套餐管理逻辑
 * Class PackageLogic
 * @package app\adminapi\logic\verify
 */
class PackageLogic extends BaseLogic
{
    /**
     * @notes 添加套餐
     * @param array $params
     * @return bool
     */
    public static function add(array $params): bool
    {
        Db::startTrans();
        try {
            Package::create([
                'series_id' => $params['series_id'],
                'name' => $params['name'],
                'price' => $params['price'],
                'auth_type' => $params['auth_type'] ?? '',
                'auth_scope' => $params['auth_scope'] ?? '',
                'description' => $params['description'] ?? '',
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
     * @notes 编辑套餐
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        Db::startTrans();
        try {
            Package::update([
                'id' => $params['id'],
                'series_id' => $params['series_id'],
                'name' => $params['name'],
                'price' => $params['price'],
                'auth_type' => $params['auth_type'] ?? '',
                'auth_scope' => $params['auth_scope'] ?? '',
                'description' => $params['description'] ?? '',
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
     * @notes 删除套餐
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        try {
            Package::destroy($params['id']);
            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 套餐详情
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        return Package::with(['series'])->findOrEmpty($params['id'])->toArray();
    }

    /**
     * @notes 更改上下架状态
     * @param array $params
     * @return bool
     */
    public static function updateStatus(array $params): bool
    {
        try {
            Package::update([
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
