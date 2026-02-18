<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\VerifyWorkbenchLogic;
use app\adminapi\logic\verify\AuthorizationLogic;
use app\adminapi\logic\verify\ProductSeriesLogic;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\QueryLog;
use app\common\model\verify\ProductSeries;
use app\common\enum\verify\QueryResultEnum;

/**
 * Feature: authorization-verification-system
 * Property 22: 仪表盘统计数据一致性
 *
 * **Validates: Requirements 8.1**
 */
class WorkbenchPropertyTest extends TestCase
{
    private array $createdRecordIds = [];
    private array $createdQueryLogIds = [];
    private array $createdSeriesIds = [];

    protected function tearDown(): void
    {
        foreach ($this->createdRecordIds as $id) {
            try {
                AuthorizationRecord::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdRecordIds = [];

        foreach ($this->createdQueryLogIds as $id) {
            try {
                QueryLog::where('id', $id)->delete();
            } catch (\Throwable $e) {
            }
        }
        $this->createdQueryLogIds = [];

        foreach ($this->createdSeriesIds as $id) {
            try {
                ProductSeries::destroy($id, true);
            } catch (\Throwable $e) {
            }
        }
        $this->createdSeriesIds = [];
    }

    /**
     * Create a product series for testing.
     */
    private function createProductSeries(): int
    {
        $name = 'test_wb_series_' . bin2hex(random_bytes(8));
        $result = ProductSeriesLogic::add([
            'name'        => $name,
            'description' => 'temp series for workbench test',
            'image'       => '',
            'is_show'     => 1,
        ]);

        if (!$result) {
            throw new \RuntimeException('Failed to create product series: ' . ProductSeriesLogic::getError());
        }

        $record = ProductSeries::where('name', $name)
            ->order('id', 'desc')
            ->findOrEmpty();

        $id = $record->id;
        $this->createdSeriesIds[] = $id;
        return $id;
    }

    /**
     * Create an authorization record for testing.
     */
    private function createAuthorizationRecord(int $seriesId): int
    {
        $result = AuthorizationLogic::add([
            'series_id'       => $seriesId,
            'product_name'    => 'wb_product_' . bin2hex(random_bytes(4)),
            'auth_subject'    => 'wb_subject_' . bin2hex(random_bytes(4)),
            'domain'          => bin2hex(random_bytes(4)) . '.example.com',
            'company_name'    => 'wb_company_' . bin2hex(random_bytes(4)),
            'person_name'     => 'wb_person_' . bin2hex(random_bytes(3)),
            'brand_name'      => 'wb_brand_' . bin2hex(random_bytes(3)),
            'auth_status'     => 1,
            'auth_start_time' => time(),
            'auth_end_time'   => 0,
        ]);

        if (!$result) {
            throw new \RuntimeException('Failed to create authorization record: ' . AuthorizationLogic::getError());
        }

        $record = AuthorizationRecord::order('id', 'desc')->findOrEmpty();
        $id = $record->id;
        $this->createdRecordIds[] = $id;
        return $id;
    }

    /**
     * Create a query log entry for today.
     */
    private function createTodayQueryLog(): int
    {
        $statuses = [QueryResultEnum::AUTHORIZED, QueryResultEnum::ABNORMAL, QueryResultEnum::NOT_FOUND];
        $log = QueryLog::create([
            'ip'            => '127.0.0.' . mt_rand(1, 254),
            'keyword'       => 'wb_test_' . bin2hex(random_bytes(4)),
            'query_type'    => mt_rand(1, 4),
            'result_status' => $statuses[array_rand($statuses)],
            'record_id'     => 0,
            'create_time'   => time(),
        ]);

        $id = $log->id;
        $this->createdQueryLogIds[] = $id;
        return $id;
    }

    /**
     * Property 22: 仪表盘统计数据一致性
     *
     * **Validates: Requirements 8.1**
     *
     * For any 时间点，仪表盘返回的授权总数应等于授权记录表中未删除记录的总数，
     * 今日查询次数应等于查询日志表中当日记录数。
     *
     * @test
     */
    public function testDashboardStatisticsConsistency(): void
    {
        $iterations = 100;
        $seriesId = $this->createProductSeries();

        $todayStart = strtotime('today');
        $todayEnd = strtotime('tomorrow');

        for ($i = 0; $i < $iterations; $i++) {
            // In some iterations, add new data to make the test meaningful
            if ($i % 5 === 0) {
                $this->createAuthorizationRecord($seriesId);
            }
            if ($i % 3 === 0) {
                $this->createTodayQueryLog();
            }

            // Get dashboard data
            $dashboard = VerifyWorkbenchLogic::index();

            // Independently count authorization records (respects soft delete)
            $independentAuthCount = AuthorizationRecord::count();

            // Independently count today's query logs
            $independentTodayQueryCount = QueryLog::where('create_time', '>=', $todayStart)
                ->where('create_time', '<', $todayEnd)
                ->count();

            // Assert total_auth_count matches
            $this->assertEquals(
                $independentAuthCount,
                $dashboard['total_auth_count'],
                "Iteration $i: total_auth_count mismatch. " .
                "Dashboard: {$dashboard['total_auth_count']}, Independent: {$independentAuthCount}"
            );

            // Assert today_query_count matches
            $this->assertEquals(
                $independentTodayQueryCount,
                $dashboard['today_query_count'],
                "Iteration $i: today_query_count mismatch. " .
                "Dashboard: {$dashboard['today_query_count']}, Independent: {$independentTodayQueryCount}"
            );
        }
    }
}
