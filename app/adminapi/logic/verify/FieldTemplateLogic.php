<?php

namespace app\adminapi\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\FieldTemplate;
use think\facade\Db;

/**
 * 字段模板管理逻辑
 * Class FieldTemplateLogic
 * @package app\adminapi\logic\verify
 */
class FieldTemplateLogic extends BaseLogic
{
    /**
     * @notes 添加字段模板
     * @param array $params
     * @return bool
     */
    public static function add(array $params): bool
    {
        Db::startTrans();
        try {
            // 检查同一产品系列下 field_key 唯一性
            $exists = FieldTemplate::where('series_id', $params['series_id'])
                ->where('field_key', $params['field_key'])
                ->findOrEmpty();
            if (!$exists->isEmpty()) {
                self::setError('字段标识已存在');
                return false;
            }

            FieldTemplate::create([
                'series_id' => $params['series_id'],
                'field_name' => $params['field_name'],
                'field_key' => $params['field_key'],
                'field_type' => $params['field_type'],
                'is_required' => $params['is_required'] ?? 0,
                'is_frontend_show' => $params['is_frontend_show'] ?? 1,
                'is_queryable' => $params['is_queryable'] ?? 0,
                'desensitize_rule' => $params['desensitize_rule'] ?? 'full',
                'options' => $params['options'] ?? '',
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
     * @notes 编辑字段模板
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        Db::startTrans();
        try {
            // 检查同一产品系列下 field_key 唯一性（排除当前记录）
            $exists = FieldTemplate::where('series_id', $params['series_id'])
                ->where('field_key', $params['field_key'])
                ->where('id', '<>', $params['id'])
                ->findOrEmpty();
            if (!$exists->isEmpty()) {
                self::setError('字段标识已存在');
                return false;
            }

            FieldTemplate::update([
                'id' => $params['id'],
                'series_id' => $params['series_id'],
                'field_name' => $params['field_name'],
                'field_key' => $params['field_key'],
                'field_type' => $params['field_type'],
                'is_required' => $params['is_required'] ?? 0,
                'is_frontend_show' => $params['is_frontend_show'] ?? 1,
                'is_queryable' => $params['is_queryable'] ?? 0,
                'desensitize_rule' => $params['desensitize_rule'] ?? 'full',
                'options' => $params['options'] ?? '',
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
     * @notes 删除字段模板
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        try {
            FieldTemplate::destroy($params['id']);
            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 字段模板详情
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        return FieldTemplate::with(['series'])->findOrEmpty($params['id'])->toArray();
    }
}
