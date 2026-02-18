<?php

namespace app\common\model\verify;

use app\common\model\BaseModel;

/**
 * 查询日志模型（无软删除，无 update_time）
 * Class QueryLog
 * @package app\common\model\verify
 */
class QueryLog extends BaseModel
{
    protected $table = 'ls_query_log';

    // 查询日志表没有 update_time 字段，关闭自动写入
    protected $updateTime = false;
}
