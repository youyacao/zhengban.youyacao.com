<?php

namespace app\common\model\verify;

use app\common\model\BaseModel;

/**
 * 字段值模型（无软删除）
 * Class FieldValue
 * @package app\common\model\verify
 */
class FieldValue extends BaseModel
{
    protected $table = 'ls_field_value';

    /**
     * @notes 关联授权记录
     * @return \think\model\relation\BelongsTo
     */
    public function record()
    {
        return $this->belongsTo(AuthorizationRecord::class, 'record_id', 'id');
    }

    /**
     * @notes 关联字段模板
     * @return \think\model\relation\BelongsTo
     */
    public function template()
    {
        return $this->belongsTo(FieldTemplate::class, 'template_id', 'id');
    }
}
