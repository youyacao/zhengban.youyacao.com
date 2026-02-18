<?php

namespace app\common\model\verify;

use app\common\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 公告模型
 * Class Announcement
 * @package app\common\model\verify
 */
class Announcement extends BaseModel
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    protected $table = 'ls_announcement';
}
