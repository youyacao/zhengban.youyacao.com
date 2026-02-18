<?php

namespace app\common\model\verify;

use app\common\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 套餐模型
 * Class Package
 * @package app\common\model\verify
 */
class Package extends BaseModel
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    protected $table = 'ls_package';

    /**
     * @notes 关联产品系列
     * @return \think\model\relation\BelongsTo
     */
    public function series()
    {
        return $this->belongsTo(ProductSeries::class, 'series_id', 'id');
    }
}
