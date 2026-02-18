<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\AnnouncementLogic;
use app\common\model\verify\Announcement;

/**
 * Feature: authorization-verification-system, Property 7: 公告 CRUD 往返一致性
 *
 * **Validates: Requirements 2.2, 2.4**
 *
 * For any 公告数据，创建后通过详情接口读取应返回与创建时一致的标题、类型、内容、置顶状态。
 */
class AnnouncementPropertyTest extends TestCase
{
    /**
     * IDs of announcements created during tests, for cleanup.
     */
    private array $createdIds = [];

    protected function tearDown(): void
    {
        // Clean up all announcements created during this test
        foreach ($this->createdIds as $id) {
            try {
                Announcement::destroy($id, true);
            } catch (\Throwable $e) {
                // ignore cleanup errors
            }
        }
        $this->createdIds = [];
    }

    /**
     * Generate a random announcement data set.
     */
    private function generateRandomAnnouncement(): array
    {
        return [
            'title'   => 'test_' . bin2hex(random_bytes(8)) . '_' . mt_rand(1, 99999),
            'type'    => mt_rand(1, 4),
            'content' => '<p>' . bin2hex(random_bytes(mt_rand(10, 100))) . '</p>',
            'is_top'  => mt_rand(0, 1),
            'is_show' => 1,
            'sort'    => mt_rand(0, 100),
        ];
    }

    /**
     * Find the most recently created announcement matching the given title.
     */
    private function findLastCreatedByTitle(string $title): ?array
    {
        $record = Announcement::where('title', $title)
            ->order('id', 'desc')
            ->findOrEmpty();

        if ($record->isEmpty()) {
            return null;
        }

        $data = $record->toArray();
        $this->createdIds[] = $data['id'];
        return $data;
    }

    /**
     * Property 7: 公告 CRUD 往返一致性
     *
     * For any 公告数据，创建后通过详情接口读取应返回与创建时一致的标题、类型、内容、置顶状态。
     *
     * @test
     */
    public function testAnnouncementCrudRoundTripConsistency(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $input = $this->generateRandomAnnouncement();

            // Create via AnnouncementLogic::add()
            $result = AnnouncementLogic::add($input);
            $this->assertTrue($result, "Iteration $i: add() should return true. Error: " . AnnouncementLogic::getError());

            // Find the created record by unique title
            $created = $this->findLastCreatedByTitle($input['title']);
            $this->assertNotNull($created, "Iteration $i: should find created announcement by title");

            // Read via AnnouncementLogic::detail()
            $detail = AnnouncementLogic::detail(['id' => $created['id']]);
            $this->assertNotEmpty($detail, "Iteration $i: detail() should return non-empty data");

            // Assert round-trip consistency for title, type, content, is_top
            $this->assertSame(
                $input['title'],
                $detail['title'],
                "Iteration $i: title should match"
            );
            $this->assertEquals(
                $input['type'],
                (int) $detail['type'],
                "Iteration $i: type should match"
            );
            $this->assertSame(
                $input['content'],
                $detail['content'],
                "Iteration $i: content should match"
            );
            $this->assertEquals(
                $input['is_top'],
                (int) $detail['is_top'],
                "Iteration $i: is_top should match"
            );
        }
    }
}
