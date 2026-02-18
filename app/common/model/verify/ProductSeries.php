<?php

namespace app\common\model\verify;

use app\common\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 产品系列模型
 * Class ProductSeries
 * @package app\common\model\verify
 */
class ProductSeries extends BaseModel
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    protected $table = 'ls_product_series';

    /**
     * @notes 关联套餐
     * @return \think\model\relation\HasMany
     */
    public function packages()
    {
        return $this->hasMany(Package::class, 'series_id', 'id');
    }

    /**
     * @notes 关联字段模板
     * @return \think\model\relation\HasMany
     */
    public function fieldTemplates()
    {
        return $this->hasMany(FieldTemplate::class, 'series_id', 'id');
    }

    /**
     * @notes 关联授权记录
     * @return \think\model\relation\HasMany
     */
    public function authorizationRecords()
    {
        return $this->hasMany(AuthorizationRecord::class, 'series_id', 'id');
    }
}
