<?php

namespace app\api\controller\verify;

use app\api\controller\BaseApiController;
use app\api\logic\verify\QueryLogic;
use think\response\Json;

/**
 * 授权查询控制器（免登录）
 * Class QueryController
 * @package app\api\controller\verify
 */
class QueryController extends BaseApiController
{
    public array $notNeedLogin = ['search', 'detail'];

    /**
     * @notes 授权查询（全局模糊搜索，返回匹配列表）
     * @return Json
     */
    public function search(): Json
    {
        $keyword = $this->request->post('keyword', '');

        if (empty(trim((string)$keyword))) {
            return $this->fail('请输入查询关键词');
        }

        $params = [
            'keyword' => trim((string)$keyword),
        ];

        $ip = $this->request->ip();

        $result = QueryLogic::search($params, $ip);
        if (false === $result) {
            return $this->fail(QueryLogic::getError());
        }

        return $this->data($result);
    }

    /**
     * @notes 授权记录详情
     * @return Json
     */
    public function detail(): Json
    {
        $id = $this->request->get('id/d', 0);

        if (empty($id)) {
            return $this->fail('缺少记录ID');
        }

        $ip = $this->request->ip();

        $result = QueryLogic::detail($id, $ip);
        if (false === $result) {
            return $this->fail(QueryLogic::getError());
        }

        return $this->data($result);
    }
}
