<?php

namespace app\api\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\FieldValue;
use app\common\model\verify\FieldTemplate;
use app\common\model\verify\QueryLog;
use app\common\enum\verify\AuthorizationStatusEnum;
use app\common\enum\verify\QueryResultEnum;
use app\common\service\ConfigService;

/**
 * 授权查询逻辑
 * Class QueryLogic
 * @package app\api\logic\verify
 */
class QueryLogic extends BaseLogic
{
    /**
     * @notes 全局搜索授权记录（模糊匹配所有字段）
     * @param array $params ['keyword' => string]
     * @param string $ip
     * @return array|false
     */
    public static function search(array $params, string $ip)
    {
        try {
            $keyword = $params['keyword'];

            // 1. 在授权记录的所有固定字段中模糊匹配
            $records = AuthorizationRecord::where(function ($query) use ($keyword) {
                $query->where('domain', 'like', '%' . $keyword . '%')
                    ->whereOr('company_name', 'like', '%' . $keyword . '%')
                    ->whereOr('person_name', 'like', '%' . $keyword . '%')
                    ->whereOr('brand_name', 'like', '%' . $keyword . '%')
                    ->whereOr('auth_subject', 'like', '%' . $keyword . '%')
                    ->whereOr('auth_no', 'like', '%' . $keyword . '%')
                    ->whereOr('product_name', 'like', '%' . $keyword . '%');
            })->select()->toArray();

            // 2. 在自定义字段值中模糊匹配
            $customMatchIds = self::matchByCustomFields($keyword);

            // 3. 合并去重
            $existingIds = array_column($records, 'id');
            if (!empty($customMatchIds)) {
                $extraIds = array_diff($customMatchIds, $existingIds);
                if (!empty($extraIds)) {
                    $extraRecords = AuthorizationRecord::whereIn('id', $extraIds)->select()->toArray();
                    $records = array_merge($records, $extraRecords);
                }
            }

            // 4. 构建列表响应
            $list = [];
            foreach ($records as $record) {
                $resultStatus = self::determineResultStatus($record);
                $list[] = [
                    'id'              => $record['id'],
                    'auth_no'         => $record['auth_no'],
                    'product_name'    => $record['product_name'],
                    'auth_subject'    => $record['auth_subject'],
                    'domain'          => $record['domain'],
                    'company_name'    => $record['company_name'],
                    'person_name'     => $record['person_name'],
                    'brand_name'      => $record['brand_name'],
                    'auth_status'     => $record['auth_status'],
                    'auth_status_desc'=> AuthorizationStatusEnum::getDesc($record['auth_status']),
                    'result_status'   => $resultStatus,
                    'result_desc'     => QueryResultEnum::getDesc($resultStatus),
                ];
            }

            // 5. 记录查询日志
            $resultStatus = empty($list) ? QueryResultEnum::NOT_FOUND : $list[0]['result_status'];
            $recordId = !empty($list) ? $list[0]['id'] : 0;
            self::logQuery($ip, $keyword, 0, $resultStatus, $recordId);

            return [
                'count' => count($list),
                'list'  => $list,
            ];
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 获取单条授权记录详情（供前端点击查看）
     * @param int $id
     * @param string $ip
     * @return array|false
     */
    public static function detail(int $id, string $ip)
    {
        try {
            $record = AuthorizationRecord::findOrEmpty($id);
            if ($record->isEmpty()) {
                self::setError('授权记录不存在');
                return false;
            }

            $record = $record->toArray();
            $resultStatus = self::determineResultStatus($record);
            $customFields = self::getDisplayCustomFields($record['id'], $record['series_id'] ?? 0);

            $logoDownloadUrl = '';
            if ($resultStatus === QueryResultEnum::AUTHORIZED) {
                $logoDownloadUrl = ConfigService::get('verify_setting', 'verify_logo_download_url', '') ?: '';
            }

            $data = [
                'result_status'     => $resultStatus,
                'result_desc'       => QueryResultEnum::getDesc($resultStatus),
                'logo_download_url' => $logoDownloadUrl ?: null,
                'risk_info'         => null,
                'record'            => [
                    'auth_no'         => self::desensitize($record['auth_no'] ?? '', 'partial'),
                    'product_name'    => $record['product_name'] ?? '',
                    'auth_subject'    => $record['auth_subject'] ?? '',
                    'domain'          => $record['domain'] ?? '',
                    'auth_status'     => $record['auth_status'],
                    'auth_status_desc'=> AuthorizationStatusEnum::getDesc($record['auth_status']),
                    'auth_start_time' => !empty($record['auth_start_time'])
                        ? date('Y-m-d', $record['auth_start_time']) : '',
                    'auth_end_time'   => (!empty($record['auth_end_time']) && $record['auth_end_time'] > 0)
                        ? date('Y-m-d', $record['auth_end_time']) : '永久',
                    'custom_fields'   => $customFields,
                ],
            ];

            if ($resultStatus === QueryResultEnum::ABNORMAL) {
                $data['risk_info'] = self::buildRiskInfo($record);
            }

            return $data;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }

    /**
     * @notes 通过自定义字段模糊匹配，返回匹配的授权记录ID列表
     */
    private static function matchByCustomFields(string $keyword): array
    {
        $queryableTemplateIds = FieldTemplate::where('is_queryable', 1)->column('id');
        if (empty($queryableTemplateIds)) {
            return [];
        }

        return FieldValue::where('template_id', 'in', $queryableTemplateIds)
            ->where('field_value', 'like', '%' . $keyword . '%')
            ->column('record_id');
    }

    /**
     * @notes 脱敏处理
     */
    public static function desensitize(string $str, string $rule = 'partial'): string
    {
        if ($rule === 'full' || $str === '') {
            return $str;
        }

        $len = mb_strlen($str);
        if ($len <= 4) {
            if ($len <= 1) return '*';
            if ($len === 2) return mb_substr($str, 0, 1) . '*';
            return mb_substr($str, 0, 1) . str_repeat('*', $len - 2) . mb_substr($str, -1);
        }

        $prefix = mb_substr($str, 0, 2);
        $suffix = mb_substr($str, -2);
        return $prefix . str_repeat('*', $len - 4) . $suffix;
    }

    /**
     * @notes 判定查询结果状态
     */
    private static function determineResultStatus(?array $record): int
    {
        if (empty($record)) {
            return QueryResultEnum::NOT_FOUND;
        }

        $authStatus = $record['auth_status'] ?? 0;
        $authEndTime = $record['auth_end_time'] ?? 0;

        if ($authStatus === AuthorizationStatusEnum::NORMAL
            && ($authEndTime == 0 || $authEndTime > time())) {
            return QueryResultEnum::AUTHORIZED;
        }

        return QueryResultEnum::ABNORMAL;
    }

    /**
     * @notes 获取前端展示的自定义字段
     */
    private static function getDisplayCustomFields(int $recordId, int $seriesId): array
    {
        $templates = FieldTemplate::where('series_id', $seriesId)
            ->where('is_frontend_show', 1)
            ->select()
            ->toArray();

        if (empty($templates)) {
            return [];
        }

        $templateIds = array_column($templates, 'id');
        $templateMap = array_column($templates, null, 'id');

        $fieldValues = FieldValue::where('record_id', $recordId)
            ->where('template_id', 'in', $templateIds)
            ->select()
            ->toArray();

        $result = [];
        foreach ($fieldValues as $fv) {
            $template = $templateMap[$fv['template_id']] ?? null;
            if (empty($template)) continue;

            $value = $fv['field_value'] ?? '';
            if (!empty($template['desensitize_rule']) && $template['desensitize_rule'] === 'partial') {
                $value = self::desensitize($value, 'partial');
            }

            $result[] = [
                'field_name'  => $template['field_name'],
                'field_value' => $value,
            ];
        }

        return $result;
    }

    /**
     * @notes 构建风险信息
     */
    private static function buildRiskInfo(array $record): array
    {
        $authStatus = $record['auth_status'] ?? 0;
        $authEndTime = $record['auth_end_time'] ?? 0;

        $reason = '';
        $suggestion = '';

        if ($authStatus === AuthorizationStatusEnum::REVOKED) {
            $reason = !empty($record['remark']) ? $record['remark'] : '授权已被撤销';
            $suggestion = '请联系授权方了解详情';
        } elseif ($authStatus === AuthorizationStatusEnum::MIGRATING) {
            $reason = '授权迁移中';
            $suggestion = '授权正在迁移中，请稍后再查询';
        } elseif ($authStatus === AuthorizationStatusEnum::EXPIRED || ($authEndTime > 0 && $authEndTime < time())) {
            $reason = '授权已过期';
            $suggestion = '请联系授权方续期或重新购买授权';
        }

        return [
            'reason'     => $reason,
            'suggestion' => $suggestion,
        ];
    }

    /**
     * @notes 记录查询日志
     */
    private static function logQuery(string $ip, string $keyword, int $queryType, int $resultStatus, int $recordId): void
    {
        QueryLog::create([
            'ip'            => $ip,
            'keyword'       => $keyword,
            'query_type'    => $queryType,
            'result_status' => $resultStatus,
            'record_id'     => $recordId,
            'create_time'   => time(),
        ]);
    }
}
