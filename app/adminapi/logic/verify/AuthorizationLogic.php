<?php

namespace app\adminapi\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\FieldValue;
use think\facade\Db;

/**
 * 授权记录管理逻辑
 * Class AuthorizationLogic
 * @package app\adminapi\logic\verify
 */
class AuthorizationLogic extends BaseLogic
{
    /**
     * @notes 生成唯一授权编号
     * @return string
     */
    public static function generateAuthNo(): string
    {
        $prefix = 'AUTH';
        $date = date('Ymd');
        $random = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        $authNo = $prefix . $date . $random;

        // 确保唯一性
        while (!AuthorizationRecord::where('auth_no', $authNo)->findOrEmpty()->isEmpty()) {
            $random = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
            $authNo = $prefix . $date . $random;
        }

        return $authNo;
    }

    /**
     * @notes 添加授权记录
     * @param array $params
     * @return bool
     */
    public static function add(array $params): bool
    {
        Db::startTrans();
        try {
            // 自动生成授权编号
            $authNo = self::generateAuthNo();

            $record = AuthorizationRecord::create([
                'series_id' => $params['series_id'],
                'auth_no' => $authNo,
                'product_name' => $params['product_name'],
                'auth_subject' => $params['auth_subject'] ?? '',
                'domain' => $params['domain'] ?? '',
                'company_name' => $params['company_name'] ?? '',
                'person_name' => $params['person_name'] ?? '',
                'brand_name' => $params['brand_name'] ?? '',
                'auth_status' => $params['auth_status'] ?? 1,
                'auth_start_time' => $params['auth_start_time'],
                'auth_end_time' => $params['auth_end_time'] ?? 0,
                'remark' => $params['remark'] ?? '',
            ]);

            // 保存自定义字段值
            if (!empty($params['field_values']) && is_array($params['field_values'])) {
                self::saveFieldValues($record->id, $params['field_values']);
            }

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 编辑授权记录
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        Db::startTrans();
        try {
            AuthorizationRecord::update([
                'id' => $params['id'],
                'series_id' => $params['series_id'],
                'product_name' => $params['product_name'],
                'auth_subject' => $params['auth_subject'] ?? '',
                'domain' => $params['domain'] ?? '',
                'company_name' => $params['company_name'] ?? '',
                'person_name' => $params['person_name'] ?? '',
                'brand_name' => $params['brand_name'] ?? '',
                'auth_status' => $params['auth_status'] ?? 1,
                'auth_start_time' => $params['auth_start_time'],
                'auth_end_time' => $params['auth_end_time'] ?? 0,
                'remark' => $params['remark'] ?? '',
            ]);

            // 删除旧的字段值并重新插入
            if (isset($params['field_values']) && is_array($params['field_values'])) {
                FieldValue::where('record_id', $params['id'])->delete();
                self::saveFieldValues($params['id'], $params['field_values']);
            }

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 删除授权记录
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        try {
            AuthorizationRecord::destroy($params['id']);
            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 授权记录详情
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $record = AuthorizationRecord::with(['series', 'fieldValues' => function ($query) {
            $query->with('template');
        }])->findOrEmpty($params['id']);

        return $record->toArray();
    }

    /**
     * @notes 保存自定义字段值
     * @param int $recordId
     * @param array $fieldValues
     * @return void
     */
    private static function saveFieldValues(int $recordId, array $fieldValues): void
    {
        $insertData = [];
        foreach ($fieldValues as $item) {
            if (empty($item['template_id'])) {
                continue;
            }
            $insertData[] = [
                'record_id' => $recordId,
                'template_id' => $item['template_id'],
                'field_value' => $item['field_value'] ?? '',
                'create_time' => time(),
                'update_time' => time(),
            ];
        }
        if (!empty($insertData)) {
            (new FieldValue())->saveAll($insertData);
        }
    }

    /**
     * @notes 批量导入授权记录
     * @param array $params 包含 'rows' 键，每行为关联数组（与导出格式一致）
     * @return bool
     */
    public static function import(array $params): bool
    {
        if (empty($params['rows']) || !is_array($params['rows'])) {
            self::setError('导入数据不能为空');
            return false;
        }

        Db::startTrans();
        try {
            foreach ($params['rows'] as $row) {
                // 基础字段
                $authNo = self::generateAuthNo();
                $record = AuthorizationRecord::create([
                    'series_id'       => $row['series_id'] ?? 0,
                    'auth_no'         => $authNo,
                    'product_name'    => $row['product_name'] ?? '',
                    'auth_subject'    => $row['auth_subject'] ?? '',
                    'domain'          => $row['domain'] ?? '',
                    'company_name'    => $row['company_name'] ?? '',
                    'person_name'     => $row['person_name'] ?? '',
                    'brand_name'      => $row['brand_name'] ?? '',
                    'auth_status'     => $row['auth_status'] ?? 1,
                    'auth_start_time' => $row['auth_start_time'] ?? 0,
                    'auth_end_time'   => $row['auth_end_time'] ?? 0,
                    'remark'          => $row['remark'] ?? '',
                ]);

                // 导入自定义字段值
                if (!empty($row['field_values']) && is_array($row['field_values'])) {
                    self::saveFieldValues($record->id, $row['field_values']);
                }
            }

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 批量导出授权记录
     * @param array $params 筛选参数（series_id, auth_status 等）
     * @return array 导出数据，包含 'headers' 和 'rows'
     */
    public static function export(array $params): array
    {
        // 构建查询条件
        $query = AuthorizationRecord::with(['fieldValues' => function ($q) {
            $q->with('template');
        }]);

        if (!empty($params['series_id'])) {
            $query->where('series_id', $params['series_id']);
        }
        if (isset($params['auth_status']) && $params['auth_status'] !== '') {
            $query->where('auth_status', $params['auth_status']);
        }
        if (!empty($params['ids']) && is_array($params['ids'])) {
            $query->whereIn('id', $params['ids']);
        }

        $records = $query->select()->toArray();

        if (empty($records)) {
            return ['headers' => [], 'rows' => []];
        }

        // 固定列头
        $headers = [
            'auth_no', 'product_name', 'auth_subject', 'domain',
            'company_name', 'person_name', 'brand_name', 'auth_status',
            'auth_start_time', 'auth_end_time', 'remark', 'series_id',
        ];

        $rows = [];
        foreach ($records as $record) {
            $row = [
                'auth_no'         => $record['auth_no'],
                'product_name'    => $record['product_name'],
                'auth_subject'    => $record['auth_subject'],
                'domain'          => $record['domain'],
                'company_name'    => $record['company_name'],
                'person_name'     => $record['person_name'],
                'brand_name'      => $record['brand_name'],
                'auth_status'     => (int) $record['auth_status'],
                'auth_start_time' => (int) $record['auth_start_time'],
                'auth_end_time'   => (int) $record['auth_end_time'],
                'remark'          => $record['remark'],
                'series_id'       => (int) $record['series_id'],
            ];

            // 附加自定义字段值
            $fieldValues = [];
            if (!empty($record['fieldValues'])) {
                foreach ($record['fieldValues'] as $fv) {
                    $fieldValues[] = [
                        'template_id' => (int) $fv['template_id'],
                        'field_value' => $fv['field_value'],
                    ];
                }
            }
            $row['field_values'] = $fieldValues;

            $rows[] = $row;
        }

        return [
            'headers' => $headers,
            'rows'    => $rows,
        ];
    }
}
