<?php

namespace app\common\model\verify;

use app\common\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 字段模板模型
 * Class FieldTemplate
 * @package app\common\model\verify
 */
class FieldTemplate extends BaseModel
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    protected $table = 'ls_field_template';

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
        return $this->hasMany(FieldValue::class, 'template_id', 'id');
    }
}
