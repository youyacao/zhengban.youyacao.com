<?php

namespace app\api\controller\verify;

use app\api\controller\BaseApiController;
use app\api\logic\verify\ProductLogic;
use think\response\Json;

/**
 * 客户端产品展示控制器（免登录）
 * Class ProductController
 * @package app\api\controller\verify
 */
class ProductController extends BaseApiController
{
    public array $notNeedLogin = ['seriesList', 'detail', 'fieldTemplates'];

    /**
     * @notes 产品系列列表（仅展示已上架产品，含价格范围）
     * @return Json
     */
    public function seriesList(): Json
    {
        $page = $this->request->get('page_no/d', 1);
        $pageSize = $this->request->get('page_size/d', 15);

        $result = ProductLogic::seriesList($page, $pageSize);
        return $this->success('', $result);
    }

    /**
     * @notes 产品详情（含已上架套餐列表）
     * @return Json
     */
    public function detail(): Json
    {
        $id = $this->request->get('id/d', 0);
        if (empty($id)) {
            return $this->fail('参数缺失');
        }

        $result = ProductLogic::detail($id);
        if (false === $result) {
            return $this->fail(ProductLogic::getError());
        }

        return $this->data($result);
    }

    /**
     * @notes 获取产品系列的字段模板列表（用于下单时动态渲染表单）
     * @return Json
     */
    public function fieldTemplates(): Json
    {
        $seriesId = $this->request->get('series_id/d', 0);
        if (empty($seriesId)) {
            return $this->fail('参数缺失');
        }

        $result = ProductLogic::fieldTemplates($seriesId);
        if (false === $result) {
            return $this->fail(ProductLogic::getError());
        }

        return $this->data($result);
    }

}
