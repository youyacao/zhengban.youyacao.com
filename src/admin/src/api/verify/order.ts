import request from '@/utils/request'

// 订单列表
export function orderLists(params: any) {
    return request.get({ url: '/verify.verifyOrder/lists', params }, { ignoreCancelToken: true })
}

// 订单详情
export function orderDetail(params: any) {
    return request.get({ url: '/verify.verifyOrder/detail', params })
}

// 订单审核（通过/拒绝）
export function orderAudit(params: any) {
    return request.post({ url: '/verify.verifyOrder/audit', params })
}
