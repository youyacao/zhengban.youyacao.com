<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\api\logic\verify\AnnouncementLogic;
use app\common\model\verify\Announcement;

/**
 * Feature: authorization-verification-system, Property 6: 公告列表排序规则
 *
 * **Validates: Requirements 2.1, 2.3**
 *
 * For any 公告集合，列表返回结果应满足：置顶公告排在非置顶公告之前，同级别内按创建时间倒序排列。
 */
class AnnouncementSortPropertyTest extends TestCase
{
    /**
     * 每次迭代中创建的公告ID，用于清理
     */
    private array $createdIds = [];

    protected function tearDown(): void
    {
        // 清理本次测试创建的所有公告
        foreach ($this->createdIds as $id) {
            try {
                Announcement::destroy($id, true);
            } catch (\Throwable $e) {
                // 忽略清理错误
            }
        }
        $this->createdIds = [];
    }

    /**
     * 生成随机公告数据并直接插入数据库，使用指定的 is_top 和 create_time
     *
     * @param int $isTop 是否置顶（0或1）
     * @param int $createTime 创建时间戳
     * @return int 插入记录的ID
     */
    private function insertAnnouncement(int $isTop, int $createTime): int
    {
        $data = [
            'title'       => 'sort_test_' . bin2hex(random_bytes(6)) . '_' . mt_rand(1, 99999),
            'type'        => mt_rand(1, 4),
            'content'     => '<p>排序测试内容_' . bin2hex(random_bytes(8)) . '</p>',
            'is_top'      => $isTop,
            'is_show'     => 1, // 必须为已发布状态，列表接口只返回 is_show=1
            'sort'        => mt_rand(0, 100),
            'create_time' => $createTime,
            'update_time' => $createTime,
        ];

        $model = new Announcement();
        $model->save($data);
        $id = (int) $model->id;
        $this->createdIds[] = $id;
        return $id;
    }

    /**
     * 生成一组随机公告，包含随机数量的置顶和非置顶公告，各自拥有不同的创建时间
     *
     * @return array 插入的公告ID列表
     */
    private function generateRandomAnnouncementSet(): array
    {
        // 随机生成 3~10 条公告
        $count = mt_rand(3, 10);
        $ids = [];

        // 基准时间：当前时间前一年内的随机起点
        $baseTime = time() - mt_rand(0, 365 * 86400);

        for ($i = 0; $i < $count; $i++) {
            $isTop = mt_rand(0, 1);
            // 每条公告的创建时间在基准时间附近随机偏移，确保时间各不相同
            $createTime = $baseTime + ($i * 100) + mt_rand(1, 99);
            $ids[] = $this->insertAnnouncement($isTop, $createTime);
        }

        return $ids;
    }

    /**
     * Property 6: 公告列表排序规则
     *
     * 置顶公告始终排在非置顶公告之前，同级别按创建时间倒序排列。
     *
     * **Validates: Requirements 2.1, 2.3**
     *
     * @test
     */
    public function testAnnouncementListSortOrder(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // 生成随机公告集合
            $insertedIds = $this->generateRandomAnnouncementSet();

            // 调用客户端公告列表接口，获取足够多的记录
            $result = AnnouncementLogic::lists(1, 1000);

            $this->assertArrayHasKey('lists', $result, "Iteration $i: 返回结果应包含 lists 字段");

            // 从返回列表中筛选出本次迭代插入的公告
            $lists = $result['lists'];
            $testItems = array_values(array_filter($lists, function ($item) use ($insertedIds) {
                return in_array((int) $item['id'], $insertedIds);
            }));

            $this->assertCount(
                count($insertedIds),
                $testItems,
                "Iteration $i: 返回列表中应包含所有本次插入的公告"
            );

            // 验证排序属性：置顶公告在非置顶公告之前
            $foundNonTop = false;
            foreach ($testItems as $idx => $item) {
                $currentIsTop = (int) $item['is_top'];

                if ($currentIsTop === 0) {
                    $foundNonTop = true;
                }

                if ($currentIsTop === 1 && $foundNonTop) {
                    $this->fail(
                        "Iteration $i, index $idx: 置顶公告(id={$item['id']})出现在非置顶公告之后，违反排序规则"
                    );
                }
            }

            // 验证同级别内按创建时间倒序排列
            // 分离置顶和非置顶组
            $topItems = array_values(array_filter($testItems, fn($item) => (int) $item['is_top'] === 1));
            $nonTopItems = array_values(array_filter($testItems, fn($item) => (int) $item['is_top'] === 0));

            // 验证置顶组内按 create_time 倒序
            for ($j = 1; $j < count($topItems); $j++) {
                $prevTime = is_numeric($topItems[$j - 1]['create_time'])
                    ? (int) $topItems[$j - 1]['create_time']
                    : strtotime($topItems[$j - 1]['create_time']);
                $currTime = is_numeric($topItems[$j]['create_time'])
                    ? (int) $topItems[$j]['create_time']
                    : strtotime($topItems[$j]['create_time']);

                $this->assertGreaterThanOrEqual(
                    $currTime,
                    $prevTime,
                    "Iteration $i, 置顶组 index $j: 前一条(create_time=$prevTime)应 >= 当前(create_time=$currTime)，按时间倒序"
                );
            }

            // 验证非置顶组内按 create_time 倒序
            for ($j = 1; $j < count($nonTopItems); $j++) {
                $prevTime = is_numeric($nonTopItems[$j - 1]['create_time'])
                    ? (int) $nonTopItems[$j - 1]['create_time']
                    : strtotime($nonTopItems[$j - 1]['create_time']);
                $currTime = is_numeric($nonTopItems[$j]['create_time'])
                    ? (int) $nonTopItems[$j]['create_time']
                    : strtotime($nonTopItems[$j]['create_time']);

                $this->assertGreaterThanOrEqual(
                    $currTime,
                    $prevTime,
                    "Iteration $i, 非置顶组 index $j: 前一条(create_time=$prevTime)应 >= 当前(create_time=$currTime)，按时间倒序"
                );
            }

            // 每次迭代后清理数据
            foreach ($this->createdIds as $id) {
                try {
                    Announcement::destroy($id, true);
                } catch (\Throwable $e) {
                    // 忽略
                }
            }
            $this->createdIds = [];
        }
    }
}
