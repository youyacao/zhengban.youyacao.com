<?php

namespace app\adminapi\logic\verify;

use app\common\logic\BaseLogic;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\QueryLog;
use app\common\model\verify\VerifyOrder;
use app\common\enum\verify\QueryResultEnum;
use app\common\enum\verify\OrderStatusEnum;

/**
 * 仪表盘逻辑
 * Class VerifyWorkbenchLogic
 * @package app\adminapi\logic\verify
 */
class VerifyWorkbenchLogic extends BaseLogic
{
    /**
     * @notes 仪表盘数据
     * @return array
     */
    public static function index(): array
    {
        $todayStart = strtotime('today');
        $todayEnd = strtotime('tomorrow');

        // 趋势数据
        $queryTrend = self::getQueryTrend();
        $authTrend = self::getAuthTrend();

        $dates = array_column($queryTrend, 'date');
        $queryCounts = array_column($queryTrend, 'count');
        $authCounts = array_column($authTrend, 'count');

        // 今日授权数
        $todayAuth = AuthorizationRecord::where('create_time', '>=', $todayStart)
            ->where('create_time', '<', $todayEnd)
            ->count();

        // 今日订单数
        $todayOrder = VerifyOrder::where('create_time', '>=', $todayStart)
            ->where('create_time', '<', $todayEnd)
            ->count();

        // 订单总额（所有已支付+已完成的订单）
        $totalOrderAmount = round((float)VerifyOrder::whereIn('order_status', [
            OrderStatusEnum::PAID_PENDING_REVIEW,
            OrderStatusEnum::COMPLETED,
        ])->sum('order_amount'), 2);

        return [
            'total_auth'         => self::getTotalAuthCount(),
            'today_query'        => self::getTodayQueryCount($todayStart, $todayEnd),
            'hit_rate'           => self::getQueryHitRate($todayStart, $todayEnd),
            'total_order_amount' => $totalOrderAmount,
            'today_auth'         => $todayAuth,
            'today_order'        => $todayOrder,
            'recent_records'     => self::getRecentRecords(),
            'recent_orders'      => self::getRecentOrders(),
            'trends'             => [
                'dates'        => $dates,
                'query_counts' => $queryCounts,
                'auth_counts'  => $authCounts,
            ],
        ];
    }


    /**
     * @notes 授权总数（未删除）
     * @return int
     */
    private static function getTotalAuthCount(): int
    {
        return AuthorizationRecord::count();
    }

    /**
     * @notes 今日查询次数
     * @param int $todayStart
     * @param int $todayEnd
     * @return int
     */
    private static function getTodayQueryCount(int $todayStart, int $todayEnd): int
    {
        return QueryLog::where('create_time', '>=', $todayStart)
            ->where('create_time', '<', $todayEnd)
            ->count();
    }

    /**
     * @notes 查询命中率（今日查询中 result_status=AUTHORIZED 的比例）
     * @param int $todayStart
     * @param int $todayEnd
     * @return float
     */
    private static function getQueryHitRate(int $todayStart, int $todayEnd): float
    {
        $totalToday = QueryLog::where('create_time', '>=', $todayStart)
            ->where('create_time', '<', $todayEnd)
            ->count();

        if ($totalToday === 0) {
            return 0;
        }

        $hitCount = QueryLog::where('create_time', '>=', $todayStart)
            ->where('create_time', '<', $todayEnd)
            ->where('result_status', QueryResultEnum::AUTHORIZED)
            ->count();

        return round($hitCount / $totalToday * 100, 2);
    }

    /**
     * @notes 近7天查询趋势
     * @return array
     */
    private static function getQueryTrend(): array
    {
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = strtotime("-{$i} days", strtotime('today'));
            $dayEnd = $dayStart + 86400;
            $date = date('Y-m-d', $dayStart);

            $count = QueryLog::where('create_time', '>=', $dayStart)
                ->where('create_time', '<', $dayEnd)
                ->count();

            $trend[] = [
                'date'  => $date,
                'count' => $count,
            ];
        }
        return $trend;
    }

    /**
     * @notes 近7天授权趋势
     * @return array
     */
    private static function getAuthTrend(): array
    {
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = strtotime("-{$i} days", strtotime('today'));
            $dayEnd = $dayStart + 86400;
            $date = date('Y-m-d', $dayStart);

            $count = AuthorizationRecord::where('create_time', '>=', $dayStart)
                ->where('create_time', '<', $dayEnd)
                ->count();

            $trend[] = [
                'date'  => $date,
                'count' => $count,
            ];
        }
        return $trend;
    }

    /**
     * @notes 近7天订单趋势
     * @return array
     */
    private static function getOrderTrend(): array
    {
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = strtotime("-{$i} days", strtotime('today'));
            $dayEnd = $dayStart + 86400;
            $date = date('Y-m-d', $dayStart);

            $query = VerifyOrder::where('create_time', '>=', $dayStart)
                ->where('create_time', '<', $dayEnd)
                ->whereIn('order_status', [
                    OrderStatusEnum::PAID_PENDING_REVIEW,
                    OrderStatusEnum::COMPLETED,
                ]);

            $count = (clone $query)->count();
            $amount = round((float)(clone $query)->sum('order_amount'), 2);

            $trend[] = [
                'date'   => $date,
                'count'  => $count,
                'amount' => $amount,
            ];
        }
        return $trend;
    }

    /**
     * @notes 最近10条授权记录
     * @return array
     */
    private static function getRecentRecords(): array
    {
        return AuthorizationRecord::order('create_time', 'desc')
            ->limit(10)
            ->field('id,auth_no,product_name,auth_subject,auth_status,create_time')
            ->select()
            ->toArray();
    }

    /**
     * @notes 最近10条订单记录
     * @return array
     */
    private static function getRecentOrders(): array
    {
        return VerifyOrder::order('create_time', 'desc')
            ->limit(10)
            ->select()
            ->toArray();
    }
}
