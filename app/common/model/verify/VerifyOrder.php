<?php

namespace app\common\model\verify;

use app\common\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 授权订单模型
 * Class VerifyOrder
 * @package app\common\model\verify
 */
class VerifyOrder extends BaseModel
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    protected $table = 'ls_verify_order';

    /**
     * @notes 关联套餐
     * @return \think\model\relation\BelongsTo
     */
    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id', 'id');
    }

    /**
     * @notes 关联产品系列
     * @return \think\model\relation\BelongsTo
     */
    public function series()
    {
        return $this->belongsTo(ProductSeries::class, 'series_id', 'id');
    }

    /**
     * @notes 关联授权记录
     * @return \think\model\relation\BelongsTo
     */
    public function authorizationRecord()
    {
        return $this->belongsTo(AuthorizationRecord::class, 'record_id', 'id');
    }
}
