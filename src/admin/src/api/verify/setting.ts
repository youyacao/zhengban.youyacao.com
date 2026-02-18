import request from '@/utils/request'

// 获取系统设置
export function getConfig(params?: any) {
    return request.get({ url: '/verify.verifySetting/getConfig', params })
}

// 保存系统设置
export function setConfig(params: any) {
    return request.post({ url: '/verify.verifySetting/setConfig', params })
}
