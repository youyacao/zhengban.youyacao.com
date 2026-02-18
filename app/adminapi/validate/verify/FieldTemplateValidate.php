<?php

namespace app\adminapi\validate\verify;

use app\common\validate\BaseValidate;
use app\common\model\verify\FieldTemplate;

/**
 * 字段模板管理验证
 * Class FieldTemplateValidate
 * @package app\adminapi\validate\verify
 */
class FieldTemplateValidate extends BaseValidate
{
    protected $rule = [
        'id' => 'require|checkFieldTemplate',
        'series_id' => 'require|integer',
        'field_name' => 'require|length:1,100',
        'field_key' => 'require|regex:/^[a-zA-Z0-9_]+$/|length:1,100',
        'field_type' => 'require|in:url,string,number,date,radio,checkbox,select,multiselect,image,file',
        'is_required' => 'in:0,1',
        'is_frontend_show' => 'in:0,1',
        'is_queryable' => 'in:0,1',
        'desensitize_rule' => 'in:full,partial',
        'sort' => 'integer|egt:0',
    ];

    protected $message = [
        'id.require' => '字段模板id不能为空',
        'series_id.require' => '产品系列不能为空',
        'series_id.integer' => '产品系列参数错误',
        'field_name.require' => '字段名称不能为空',
        'field_name.length' => '字段名称长度须在1-100位字符',
        'field_key.require' => '字段标识不能为空',
        'field_key.regex' => '字段标识只能包含字母、数字和下划线',
        'field_key.length' => '字段标识长度须在1-100位字符',
        'field_type.require' => '字段类型不能为空',
        'field_type.in' => '字段类型值错误',
        'is_required.in' => '是否必填值错误',
        'is_frontend_show.in' => '是否前端展示值错误',
        'is_queryable.in' => '是否参与查询值错误',
        'desensitize_rule.in' => '脱敏规则值错误',
        'sort.integer' => '排序值须为整数',
        'sort.egt' => '排序值须大于等于0',
    ];

    public function sceneAdd()
    {
        return $this->remove('id', 'require|checkFieldTemplate');
    }

    public function sceneEdit()
    {
        return $this;
    }

    public function sceneDetail()
    {
        return $this->only(['id']);
    }

    public function sceneDelete()
    {
        return $this->only(['id']);
    }

    /**
     * @notes 检查字段模板是否存在
     * @param $value
     * @return bool|string
     */
    public function checkFieldTemplate($value)
    {
        $fieldTemplate = FieldTemplate::findOrEmpty($value);
        if ($fieldTemplate->isEmpty()) {
            return '字段模板不存在';
        }
        return true;
    }
}
