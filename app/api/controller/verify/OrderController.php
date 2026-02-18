<?php

namespace app\api\controller\verify;

use app\api\controller\BaseApiController;
use app\api\logic\verify\OrderLogic;
use app\common\enum\PayEnum;
use app\common\enum\YesNoEnum;
use app\common\model\pay\PayWay;
use app\common\service\FileService;
use think\response\Json;

/**
 * 客户端订单控制器（免登录）
 * Class OrderController
 * @package app\api\controller\verify
 */
class OrderController extends BaseApiController
{
    public array $notNeedLogin = ['submit', 'prepay', 'payStatus', 'detail', 'payWays', 'confirmPay'];

    /**
     * @notes 提交订单
     * @return Json
     */
    public function submit(): Json
    {
        $params = $this->request->post();

        if (empty($params['package_id'])) {
            return $this->fail('请选择套餐');
        }

        $result = OrderLogic::submit($params);
        if (false === $result) {
            return $this->fail(OrderLogic::getError());
        }

        return $this->data($result);
    }

    /**
     * @notes 发起支付
     * @return Json
     */
    public function prepay(): Json
    {
        $params = $this->request->post();

        if (empty($params['order_id'])) {
            return $this->fail('请选择订单');
        }

        if (empty($params['pay_way'])) {
            return $this->fail('请选择支付方式');
        }

        $result = OrderLogic::prepay($params);
        if (false === $result) {
            return $this->fail(OrderLogic::getError());
        }

        return $this->data($result);
    }

    /**
     * @notes 查询支付状态
     * @return Json
     */
    public function payStatus(): Json
    {
        $orderId = $this->request->get('order_id');

        if (empty($orderId)) {
            return $this->fail('缺少订单ID');
        }

        $result = OrderLogic::payStatus(['order_id' => $orderId]);
        if (false === $result) {
            return $this->fail(OrderLogic::getError());
        }

        return $this->data($result);
    }

    /**
     * @notes 订单详情
     * @return Json
     */
    public function detail(): Json
    {
        $orderSn = $this->request->get('order_sn');

        if (empty($orderSn)) {
            return $this->fail('缺少订单编号');
        }

        $result = OrderLogic::detail(['order_sn' => $orderSn]);
        if (false === $result) {
            return $this->fail(OrderLogic::getError());
        }

        return $this->data($result);
    }

    /**
     * @notes 获取可用支付方式（免登录，使用H5场景）
     * @return Json
     */
    public function payWays(): Json
    {
        try {
            // 使用H5场景(scene=3)获取已启用的支付方式
            $scene = intval($this->request->get('scene', 3));

            $payWays = PayWay::alias('pw')
                ->join('dev_pay_config dp', 'pw.pay_config_id = dp.id')
                ->where(['pw.scene' => $scene, 'pw.status' => YesNoEnum::YES])
                ->field('dp.id,dp.name,dp.pay_way,dp.icon,dp.sort,dp.remark,pw.is_default')
                ->order('pw.is_default desc,dp.sort desc,dp.id asc')
                ->select()
                ->toArray();

            // 过滤掉余额支付（免登录场景不支持）
            $payWays = array_values(array_filter($payWays, function ($item) {
                return $item['pay_way'] != PayEnum::BALANCE_PAY;
            }));

            foreach ($payWays as &$item) {
                $item['icon'] = FileService::getFileUrl($item['icon']);
                if ($item['pay_way'] == PayEnum::WECHAT_PAY) {
                    $item['extra'] = '微信快捷支付';
                }
                if ($item['pay_way'] == PayEnum::ALI_PAY) {
                    $item['extra'] = '支付宝快捷支付';
                }
            }

            return $this->data(['lists' => $payWays]);
        } catch (\Exception $e) {
            return $this->fail($e->getMessage());
        }
    }

    /**
     * @notes 确认支付（支付宝同步跳转回来后主动确认）
     * @return Json
     */
    public function confirmPay(): Json
    {
        $orderSn = $this->request->post('order_sn', '');
        $tradeNo = $this->request->post('trade_no', '');

        if (empty($orderSn)) {
            return $this->fail('缺少订单编号');
        }

        $result = OrderLogic::confirmAlipayPayment($orderSn, $tradeNo);
        if (false === $result) {
            return $this->fail(OrderLogic::getError());
        }

        return $this->data($result);
    }
}
