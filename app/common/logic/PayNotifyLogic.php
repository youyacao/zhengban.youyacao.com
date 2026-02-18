<?php
// +----------------------------------------------------------------------
// | likeadmin快速开发前后端分离管理后台（PHP版）
// +----------------------------------------------------------------------
// | 欢迎阅读学习系统程序代码，建议反馈是我们前进的动力
// | 开源版本可自由商用，可去除界面版权logo
// | gitee下载：https://gitee.com/likeshop_gitee/likeadmin
// | github下载：https://github.com/likeshop-github/likeadmin
// | 访问官网：https://www.likeadmin.cn
// | likeadmin团队 版权所有 拥有最终解释权
// +----------------------------------------------------------------------
// | author: likeadminTeam
// +----------------------------------------------------------------------

namespace app\common\logic;

use app\common\enum\PayEnum;
use app\common\enum\user\AccountLogEnum;
use app\common\enum\verify\OrderStatusEnum;
use app\common\model\recharge\RechargeOrder;
use app\common\model\user\User;
use app\common\model\verify\AuthorizationRecord;
use app\common\model\verify\VerifyOrder;
use app\common\service\ConfigService;
use app\adminapi\logic\verify\AuthorizationLogic;
use think\facade\Db;
use think\facade\Log;

/**
 * 支付成功后处理订单状态
 * Class PayNotifyLogic
 * @package app\api\logic
 */
class PayNotifyLogic extends BaseLogic
{

    public static function handle($action, $orderSn, $extra = [])
    {
        Db::startTrans();
        try {
            self::$action($orderSn, $extra);
            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            Log::write(implode('-', [
                __CLASS__,
                __FUNCTION__,
                $e->getFile(),
                $e->getLine(),
                $e->getMessage()
            ]));
            self::setError($e->getMessage());
            return $e->getMessage();
        }
    }


    /**
     * @notes 充值回调
     * @param $orderSn
     * @param array $extra
     * @author 段誉
     * @date 2023/2/27 15:28
     */
    public static function recharge($orderSn, array $extra = [])
    {
        $order = RechargeOrder::where('sn', $orderSn)->findOrEmpty();
        // 增加用户累计充值金额及用户余额
        $user = User::findOrEmpty($order->user_id);
        $user->total_recharge_amount += $order->order_amount;
        $user->user_money += $order->order_amount;
        $user->save();

        // 记录账户流水
        AccountLogLogic::add(
            $order->user_id,
            AccountLogEnum::UM_INC_RECHARGE,
            AccountLogEnum::INC,
            $order->order_amount,
            $order->sn,
            '用户充值'
        );

        // 更新充值订单状态
        $order->transaction_id = $extra['transaction_id'] ?? '';
        $order->pay_status = PayEnum::ISPAID;
        $order->pay_time = time();
        $order->save();
    }


    /**
     * @notes 授权订单支付回调
     * @param $orderSn
     * @param array $extra
     */
    public static function verify_order($orderSn, array $extra = [])
    {
        $order = VerifyOrder::where('order_sn', $orderSn)->findOrEmpty();
        if ($order->isEmpty()) {
            throw new \Exception('授权订单不存在');
        }

        // 更新支付状态
        $order->pay_status = 1;
        $order->pay_time = time();
        $order->transaction_id = $extra['transaction_id'] ?? '';

        // 读取授权发放模式配置
        $authMode = ConfigService::get('verify_setting', 'verify_auth_mode', 'auto');

        if ($authMode === 'auto') {
            // 自动发放：生成授权记录
            $authInfo = json_decode($order->auth_info, true) ?: [];

            $authNo = AuthorizationLogic::generateAuthNo();

            $record = AuthorizationRecord::create([
                'series_id'       => $order->series_id,
                'auth_no'         => $authNo,
                'product_name'    => $order->package->name ?? '',
                'auth_subject'    => $authInfo['auth_subject'] ?? ($order->contact_name ?? ''),
                'domain'          => $authInfo['domain'] ?? '',
                'company_name'    => $authInfo['company_name'] ?? '',
                'person_name'     => $authInfo['person_name'] ?? '',
                'brand_name'      => $authInfo['brand_name'] ?? '',
                'auth_status'     => 1,
                'auth_start_time' => time(),
                'auth_end_time'   => 0,
                'remark'          => '订单自动发放，订单号：' . $orderSn,
            ]);

            $order->record_id = $record->id;
            $order->order_status = OrderStatusEnum::COMPLETED;
        } else {
            // 人工审核模式：标记待审核
            $order->order_status = OrderStatusEnum::PAID_PENDING_REVIEW;
        }

        $order->save();
    }


}
