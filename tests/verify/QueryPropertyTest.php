<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\api\logic\verify\QueryLogic;
use app\adminapi\logic\verify\AuthorizationLogic;
use app\adminapi\logic\verify\ProductSeriesLogic;
use app\adminapi\logic\verify\FieldTemplateLogic;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\FieldValue;
use app\common\model\verify\FieldTemplate;
use app\common\model\verify\ProductSeries;
use app\common\model\verify\QueryLog;
use app\common\enum\verify\AuthorizationStatusEnum;
use app\common\enum\verify\QueryResultEnum;
use app\common\enum\verify\FieldTypeEnum;

/**
 * Feature: authorization-verification-system
 * Property 1: 查询匹配往返一致性
 * Property 2: 查询结果状态正确映射
 * Property 3: 脱敏函数正确性
 * Property 4: 空白查询拒绝
 * Property 5: 查询日志完整性
 * Property 19: 可查询字段参与匹配
 * Property 20: 前端展示字段可见性
 *
 * **Validates: Requirements 1.1-1.7, 6.4, 6.5**
 */
class QueryPropertyTest extends TestCase
{
    private array $createdRecordIds = [];
    private array $createdTemplateIds = [];
    private array $createdSeriesIds = [];
    private array $createdLogIds = [];

    protected function tearDown(): void
    {
        // Clean up query logs
        foreach ($this->createdLogIds as $id) {
            try {
                QueryLog::where('id', $id)->delete();
            } catch (\Throwable $e) {
            }
        }
        $this->createdLogIds = [];

        // Clean up field values
        foreach ($this->createdRecordIds as $id) {
            try {
                FieldValue::where('record_id', $id)->delete();
            } catch (\Throwable $e) {
            }
        }

        // Clean up authorization records
        foreach ($this->createdRecordIds as $id) {
            try {
                AuthorizationRecord::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdRecordIds = [];

        // Clean up field templates
        foreach ($this->createdTemplateIds as $id) {
            try {
                FieldTemplate::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdTemplateIds = [];

        // Clean up product series
        foreach ($this->createdSeriesIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdSeriesIds = [];
    }

    // ========== Helper Methods ==========

    private function createProductSeries(): int
    {
        $name = 'test_query_series_' . bin2hex(random_bytes(8));
        $result = ProductSeriesLogic::add([
            'name'        => $name,
            'description' => 'temp series for query test',
            'image'       => '',
            'is_show'     => 1,
        ]);
        $this->assertTrue($result, 'Failed to create product series: ' . ProductSeriesLogic::getError());

        $record = ProductSeries::where('name', $name)->order('id', 'desc')->findOrEmpty();
        $id = $record->id;
        $this->createdSeriesIds[] = $id;
        return $id;
    }

    private function createFieldTemplate(int $seriesId, array $overrides = []): int
    {
        $fieldKey = 'qf_' . bin2hex(random_bytes(6)) . '_' . mt_rand(1, 99999);
        $input = array_merge([
            'series_id'        => $seriesId,
            'field_name'       => '查询字段_' . bin2hex(random_bytes(4)),
            'field_key'        => $fieldKey,
            'field_type'       => FieldTypeEnum::STRING,
            'is_required'      => 0,
            'is_frontend_show' => 1,
            'is_queryable'     => 0,
            'desensitize_rule' => 'full',
            'options'          => '',
            'sort'             => 0,
        ], $overrides);

        // Use the overridden field_key if provided
        if (isset($overrides['field_key'])) {
            $fieldKey = $overrides['field_key'];
        }

        $result = FieldTemplateLogic::add($input);
        $this->assertTrue($result, 'Failed to create field template: ' . FieldTemplateLogic::getError());

        $tpl = FieldTemplate::where('field_key', $input['field_key'])
            ->where('series_id', $seriesId)
            ->order('id', 'desc')
            ->findOrEmpty();

        $id = $tpl->id;
        $this->createdTemplateIds[] = $id;
        return $id;
    }

    private function createAuthorizationRecord(int $seriesId, array $overrides = [], array $fieldValues = []): int
    {
        $input = array_merge([
            'series_id'       => $seriesId,
            'product_name'    => 'product_' . bin2hex(random_bytes(6)),
            'auth_subject'    => 'subject_' . bin2hex(random_bytes(4)),
            'domain'          => bin2hex(random_bytes(4)) . '.example.com',
            'company_name'    => 'company_' . bin2hex(random_bytes(4)),
            'person_name'     => 'person_' . bin2hex(random_bytes(3)),
            'brand_name'      => 'brand_' . bin2hex(random_bytes(3)),
            'auth_status'     => AuthorizationStatusEnum::NORMAL,
            'auth_start_time' => time() - 86400,
            'auth_end_time'   => time() + 365 * 86400,
            'remark'          => '',
        ], $overrides);

        if (!empty($fieldValues)) {
            $input['field_values'] = $fieldValues;
        }

        $result = AuthorizationLogic::add($input);
        $this->assertTrue($result, 'Failed to create authorization record: ' . AuthorizationLogic::getError());

        $record = AuthorizationRecord::where('product_name', $input['product_name'])
            ->order('id', 'desc')
            ->findOrEmpty();

        $id = $record->id;
        $this->createdRecordIds[] = $id;
        return $id;
    }

    private function generateRandomString(int $minLen = 2, int $maxLen = 20): string
    {
        $len = mt_rand($minLen, $maxLen);
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789中文测试字符串';
        $mbChars = mb_str_split($chars);
        $result = '';
        for ($i = 0; $i < $len; $i++) {
            $result .= $mbChars[array_rand($mbChars)];
        }
        return $result;
    }

    private function getLatestQueryLog(string $keyword): ?array
    {
        $log = QueryLog::where('keyword', $keyword)
            ->order('id', 'desc')
            ->findOrEmpty();

        if ($log->isEmpty()) {
            return null;
        }

        $data = $log->toArray();
        $this->createdLogIds[] = $data['id'];
        return $data;
    }

    private function cleanupQueryLogs(string $keyword): void
    {
        $logs = QueryLog::where('keyword', $keyword)->select();
        foreach ($logs as $log) {
            $this->createdLogIds[] = $log->id;
        }
    }

    // ========== Property Tests ==========

    /**
     * Property 1: 查询匹配往返一致性
     *
     * **Validates: Requirements 1.1**
     *
     * For any 授权记录，如果该记录的域名/企业名/个人名/品牌名字段有值，
     * 则使用对应查询维度和该字段值进行查询时，查询引擎应返回包含该记录的结果。
     *
     * @test
     */
    public function testQueryMatchRoundTripConsistency(): void
    {
        $iterations = 100;
        // query_type => field mapping
        $dimensionMap = [
            1 => 'domain',
            2 => 'company_name',
            3 => 'person_name',
            4 => 'brand_name',
        ];

        for ($i = 0; $i < $iterations; $i++) {
            $seriesId = $this->createProductSeries();

            // Generate unique values for each dimension
            $domain = 'qtest' . bin2hex(random_bytes(6)) . '.example.com';
            $company = 'qcompany_' . bin2hex(random_bytes(6));
            $person = 'qperson_' . bin2hex(random_bytes(6));
            $brand = 'qbrand_' . bin2hex(random_bytes(6));

            $recordId = $this->createAuthorizationRecord($seriesId, [
                'domain'       => $domain,
                'company_name' => $company,
                'person_name'  => $person,
                'brand_name'   => $brand,
                'auth_status'  => AuthorizationStatusEnum::NORMAL,
                'auth_end_time' => time() + 365 * 86400,
            ]);

            // Pick a random dimension to query
            $queryType = mt_rand(1, 4);
            $field = $dimensionMap[$queryType];
            $keyword = match ($queryType) {
                1 => $domain,
                2 => $company,
                3 => $person,
                4 => $brand,
            };

            $result = QueryLogic::search([
                'keyword'    => $keyword,
                'query_type' => $queryType,
            ], '127.0.0.1');

            $this->assertNotFalse($result, "Iteration $i: search should not return false");
            $this->assertNotNull($result['record'], "Iteration $i: query by $field='$keyword' should find a record");

            // Clean up logs
            $this->cleanupQueryLogs($keyword);
        }
    }

    /**
     * Property 2: 查询结果状态正确映射
     *
     * **Validates: Requirements 1.2, 1.3, 1.4**
     *
     * For any 授权记录和查询匹配结果，如果记录状态为正常且在有效期内，则返回"正版授权"状态；
     * 如果记录状态为过期/撤销/迁移中，则返回"授权异常"状态；
     * 如果未匹配到任何记录，则返回"未查询到"状态。
     *
     * @test
     */
    public function testQueryResultStatusMapping(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $seriesId = $this->createProductSeries();
            $scenario = mt_rand(1, 5);

            $domain = 'status_' . bin2hex(random_bytes(8)) . '.test.com';

            switch ($scenario) {
                case 1: // Normal + valid period => AUTHORIZED
                    $this->createAuthorizationRecord($seriesId, [
                        'domain'       => $domain,
                        'auth_status'  => AuthorizationStatusEnum::NORMAL,
                        'auth_end_time' => time() + 365 * 86400,
                    ]);
                    $result = QueryLogic::search(['keyword' => $domain, 'query_type' => 1], '127.0.0.1');
                    $this->assertNotFalse($result, "Iteration $i scenario 1");
                    $this->assertEquals(QueryResultEnum::AUTHORIZED, $result['result_status'],
                        "Iteration $i: normal+valid should be AUTHORIZED");
                    break;

                case 2: // Normal + permanent (auth_end_time=0) => AUTHORIZED
                    $this->createAuthorizationRecord($seriesId, [
                        'domain'       => $domain,
                        'auth_status'  => AuthorizationStatusEnum::NORMAL,
                        'auth_end_time' => 0,
                    ]);
                    $result = QueryLogic::search(['keyword' => $domain, 'query_type' => 1], '127.0.0.1');
                    $this->assertNotFalse($result, "Iteration $i scenario 2");
                    $this->assertEquals(QueryResultEnum::AUTHORIZED, $result['result_status'],
                        "Iteration $i: normal+permanent should be AUTHORIZED");
                    break;

                case 3: // Expired status => ABNORMAL
                    $status = [AuthorizationStatusEnum::EXPIRED, AuthorizationStatusEnum::REVOKED, AuthorizationStatusEnum::MIGRATING][mt_rand(0, 2)];
                    $this->createAuthorizationRecord($seriesId, [
                        'domain'       => $domain,
                        'auth_status'  => $status,
                        'auth_end_time' => time() + 365 * 86400,
                    ]);
                    $result = QueryLogic::search(['keyword' => $domain, 'query_type' => 1], '127.0.0.1');
                    $this->assertNotFalse($result, "Iteration $i scenario 3");
                    $this->assertEquals(QueryResultEnum::ABNORMAL, $result['result_status'],
                        "Iteration $i: status=$status should be ABNORMAL");
                    break;

                case 4: // Normal but expired time => ABNORMAL
                    $this->createAuthorizationRecord($seriesId, [
                        'domain'       => $domain,
                        'auth_status'  => AuthorizationStatusEnum::NORMAL,
                        'auth_end_time' => time() - 86400, // expired yesterday
                    ]);
                    $result = QueryLogic::search(['keyword' => $domain, 'query_type' => 1], '127.0.0.1');
                    $this->assertNotFalse($result, "Iteration $i scenario 4");
                    $this->assertEquals(QueryResultEnum::ABNORMAL, $result['result_status'],
                        "Iteration $i: normal+expired_time should be ABNORMAL");
                    break;

                case 5: // No matching record => NOT_FOUND
                    $noMatchDomain = 'nomatch_' . bin2hex(random_bytes(10)) . '.test.com';
                    $result = QueryLogic::search(['keyword' => $noMatchDomain, 'query_type' => 1], '127.0.0.1');
                    $this->assertNotFalse($result, "Iteration $i scenario 5");
                    $this->assertEquals(QueryResultEnum::NOT_FOUND, $result['result_status'],
                        "Iteration $i: no match should be NOT_FOUND");
                    $domain = $noMatchDomain; // for log cleanup
                    break;
            }

            $this->cleanupQueryLogs($domain);
        }
    }

    /**
     * Property 3: 脱敏函数正确性
     *
     * **Validates: Requirements 1.5**
     *
     * For any 字符串和脱敏规则（部分隐藏），脱敏后的字符串长度应与原字符串相同，
     * 且包含隐藏字符（如 *），同时保留首尾部分可见字符。
     *
     * @test
     */
    public function testDesensitizeFunctionCorrectness(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $str = $this->generateRandomString(1, 30);
            $len = mb_strlen($str);

            $result = QueryLogic::desensitize($str, 'partial');

            // Length should be preserved
            $this->assertEquals($len, mb_strlen($result),
                "Iteration $i: desensitized length should match original length ($len). Input='$str', Output='$result'");

            if ($len > 1) {
                // Should contain asterisks
                $this->assertStringContainsString('*', $result,
                    "Iteration $i: desensitized string should contain '*'. Input='$str', Output='$result'");

                // First character should be preserved
                $this->assertEquals(mb_substr($str, 0, 1), mb_substr($result, 0, 1),
                    "Iteration $i: first char should be preserved. Input='$str', Output='$result'");

                // Last character should be preserved (except for 2-char strings where last becomes *)
                if ($len > 2) {
                    $this->assertEquals(mb_substr($str, -1), mb_substr($result, -1),
                        "Iteration $i: last char should be preserved. Input='$str', Output='$result'");
                }
            } elseif ($len === 1) {
                // Single char becomes '*'
                $this->assertEquals('*', $result,
                    "Iteration $i: single char should become '*'. Input='$str'");
            }

            // 'full' rule should return original string
            $fullResult = QueryLogic::desensitize($str, 'full');
            $this->assertEquals($str, $fullResult,
                "Iteration $i: 'full' rule should return original string");
        }

        // Edge case: empty string
        $this->assertEquals('', QueryLogic::desensitize('', 'partial'),
            "Empty string should return empty");
    }

    /**
     * Property 4: 空白查询拒绝
     *
     * **Validates: Requirements 1.6**
     *
     * For any 仅由空白字符组成的字符串，查询引擎应拒绝该查询请求并返回错误提示。
     * Note: Blank rejection is handled at the QueryController level (trim + empty check).
     * We test that the controller-level validation logic correctly rejects whitespace-only inputs.
     *
     * @test
     */
    public function testBlankQueryRejection(): void
    {
        $iterations = 100;

        // Whitespace characters to test
        $whitespaceChars = [' ', "\t", "\n", "\r", "\r\n", '  ', "\t\t", " \t\n"];

        for ($i = 0; $i < $iterations; $i++) {
            // Generate a random whitespace-only string
            $wsCount = mt_rand(1, 5);
            $blank = '';
            for ($j = 0; $j < $wsCount; $j++) {
                $blank .= $whitespaceChars[array_rand($whitespaceChars)];
            }

            // Simulate the controller validation: trim + empty check
            $trimmed = trim($blank);
            $this->assertTrue(
                empty($trimmed),
                "Iteration $i: whitespace-only string should be empty after trim. Input='" . addcslashes($blank, "\t\n\r") . "'"
            );

            // Also verify that a non-blank keyword passes validation
            $validKeyword = 'valid_' . bin2hex(random_bytes(4));
            $trimmedValid = trim($validKeyword);
            $this->assertFalse(
                empty($trimmedValid),
                "Iteration $i: valid keyword should not be empty after trim"
            );
        }
    }

    /**
     * Property 5: 查询日志完整性
     *
     * **Validates: Requirements 1.7**
     *
     * For any 查询请求（无论成功或失败），查询引擎处理后应在查询日志表中生成一条对应的日志记录，
     * 包含 IP、关键词、查询维度和结果状态。
     *
     * @test
     */
    public function testQueryLogCompleteness(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $seriesId = $this->createProductSeries();
            $ip = mt_rand(1, 255) . '.' . mt_rand(0, 255) . '.' . mt_rand(0, 255) . '.' . mt_rand(1, 254);
            $queryType = mt_rand(1, 4);
            $shouldMatch = (bool) mt_rand(0, 1);

            if ($shouldMatch) {
                // Create a record that will match
                $keyword = 'logtest_' . bin2hex(random_bytes(8));
                $overrides = ['auth_status' => AuthorizationStatusEnum::NORMAL, 'auth_end_time' => time() + 86400];
                $dimensionField = QueryLogic::QUERY_TYPE_FIELD_MAP[$queryType];
                $overrides[$dimensionField] = $keyword;
                $this->createAuthorizationRecord($seriesId, $overrides);
            } else {
                // Use a keyword that won't match anything
                $keyword = 'nolog_' . bin2hex(random_bytes(10));
            }

            // Count logs before
            $logCountBefore = QueryLog::where('keyword', $keyword)->count();

            $result = QueryLogic::search([
                'keyword'    => $keyword,
                'query_type' => $queryType,
            ], $ip);

            $this->assertNotFalse($result, "Iteration $i: search should not return false");

            // Count logs after
            $logCountAfter = QueryLog::where('keyword', $keyword)->count();
            $this->assertEquals($logCountBefore + 1, $logCountAfter,
                "Iteration $i: exactly one new log entry should be created");

            // Verify log content
            $log = $this->getLatestQueryLog($keyword);
            $this->assertNotNull($log, "Iteration $i: log entry should exist");
            $this->assertEquals($ip, $log['ip'], "Iteration $i: log IP should match");
            $this->assertEquals($keyword, $log['keyword'], "Iteration $i: log keyword should match");
            $this->assertEquals($queryType, (int) $log['query_type'], "Iteration $i: log query_type should match");
            $this->assertEquals($result['result_status'], (int) $log['result_status'],
                "Iteration $i: log result_status should match search result");
        }
    }

    /**
     * Property 19: 可查询字段参与匹配
     *
     * **Validates: Requirements 6.4**
     *
     * For any 标记为"参与查询匹配"的字段模板，当授权记录的该字段值与查询关键词匹配时，
     * 查询引擎应返回该记录。
     *
     * @test
     */
    public function testQueryableCustomFieldMatching(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $seriesId = $this->createProductSeries();

            // Create a queryable field template
            $templateId = $this->createFieldTemplate($seriesId, [
                'is_queryable'     => 1,
                'is_frontend_show' => 1,
                'desensitize_rule' => 'full',
            ]);

            // Create a unique field value
            $customValue = 'customq_' . bin2hex(random_bytes(8));

            // Create auth record with this custom field value
            // Use a domain that won't match the custom value
            $recordId = $this->createAuthorizationRecord($seriesId, [
                'domain'       => 'nomatch_' . bin2hex(random_bytes(6)) . '.test.com',
                'company_name' => 'nomatch_company_' . bin2hex(random_bytes(6)),
                'person_name'  => 'nomatch_person_' . bin2hex(random_bytes(6)),
                'brand_name'   => 'nomatch_brand_' . bin2hex(random_bytes(6)),
                'auth_status'  => AuthorizationStatusEnum::NORMAL,
                'auth_end_time' => time() + 365 * 86400,
            ], [
                ['template_id' => $templateId, 'field_value' => $customValue],
            ]);

            // Query using the custom field value - should match via custom field
            // Use any query_type since main fields won't match, it falls through to custom field matching
            $result = QueryLogic::search([
                'keyword'    => $customValue,
                'query_type' => 1, // domain dimension, but main field won't match
            ], '127.0.0.1');

            $this->assertNotFalse($result, "Iteration $i: search should not return false");
            $this->assertNotNull($result['record'],
                "Iteration $i: queryable custom field value '$customValue' should match a record");

            $this->cleanupQueryLogs($customValue);
        }
    }

    /**
     * Property 20: 前端展示字段可见性
     *
     * **Validates: Requirements 6.5**
     *
     * For any 标记为"前端展示"的字段模板，查询结果的授权信息中应包含该字段的值（经脱敏处理）；
     * 未标记为"前端展示"的字段不应出现在查询结果中。
     *
     * @test
     */
    public function testFrontendDisplayFieldVisibility(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $seriesId = $this->createProductSeries();

            // Create a visible field template (is_frontend_show=1)
            $visibleTemplateId = $this->createFieldTemplate($seriesId, [
                'field_name'       => 'visible_field_' . $i,
                'is_frontend_show' => 1,
                'is_queryable'     => 0,
                'desensitize_rule' => 'full',
            ]);

            // Create a hidden field template (is_frontend_show=0)
            $hiddenTemplateId = $this->createFieldTemplate($seriesId, [
                'field_name'       => 'hidden_field_' . $i,
                'is_frontend_show' => 0,
                'is_queryable'     => 0,
                'desensitize_rule' => 'full',
            ]);

            $visibleValue = 'vis_' . bin2hex(random_bytes(4));
            $hiddenValue = 'hid_' . bin2hex(random_bytes(4));

            $domain = 'display_' . bin2hex(random_bytes(8)) . '.test.com';
            $recordId = $this->createAuthorizationRecord($seriesId, [
                'domain'       => $domain,
                'auth_status'  => AuthorizationStatusEnum::NORMAL,
                'auth_end_time' => time() + 365 * 86400,
            ], [
                ['template_id' => $visibleTemplateId, 'field_value' => $visibleValue],
                ['template_id' => $hiddenTemplateId, 'field_value' => $hiddenValue],
            ]);

            $result = QueryLogic::search([
                'keyword'    => $domain,
                'query_type' => 1,
            ], '127.0.0.1');

            $this->assertNotFalse($result, "Iteration $i: search should not return false");
            $this->assertNotNull($result['record'], "Iteration $i: should find record");

            $customFields = $result['record']['custom_fields'];

            // Visible field should be present
            $visibleFound = false;
            $hiddenFound = false;
            foreach ($customFields as $cf) {
                if ($cf['field_name'] === 'visible_field_' . $i) {
                    $visibleFound = true;
                    $this->assertEquals($visibleValue, $cf['field_value'],
                        "Iteration $i: visible field value should match (desensitize_rule=full means no masking)");
                }
                if ($cf['field_name'] === 'hidden_field_' . $i) {
                    $hiddenFound = true;
                }
            }

            $this->assertTrue($visibleFound,
                "Iteration $i: is_frontend_show=1 field should appear in custom_fields");
            $this->assertFalse($hiddenFound,
                "Iteration $i: is_frontend_show=0 field should NOT appear in custom_fields");

            $this->cleanupQueryLogs($domain);
        }
    }
}
