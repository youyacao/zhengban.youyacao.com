<?php

namespace app\common\model\verify;

use app\common\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 授权记录模型
 * Class AuthorizationRecord
 * @package app\common\model\verify
 */
class AuthorizationRecord extends BaseModel
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    protected $table = 'ls_authorization_record';

    /**
     * @notes 关联产品系列
     * @return \think\model\relation\BelongsTo
     */
    public function series()
    {
        return $this->belongsTo(ProductSeries::class, 'series_id', 'id');
    }

    /**
     * @notes 关联字段值
     * @return \think\model\relation\HasMany
     */
    public function fieldValues()
    {
        return $this->hasMany(FieldValue::class, 'record_id', 'id');
    }
}
