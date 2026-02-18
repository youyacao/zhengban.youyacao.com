import request from '@/utils/request'

// 仪表盘数据
export function workbenchIndex(params?: any) {
    return request.get({ url: '/verify.verifyWorkbench/index', params })
}
