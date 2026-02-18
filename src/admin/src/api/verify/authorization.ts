import request from '@/utils/request'

// 授权记录列表
export function authorizationLists(params: any) {
    return request.get({ url: '/verify.authorization/lists', params }, { ignoreCancelToken: true })
}

// 授权记录详情
export function authorizationDetail(params: any) {
    return request.get({ url: '/verify.authorization/detail', params })
}

// 添加授权记录
export function authorizationAdd(params: any) {
    return request.post({ url: '/verify.authorization/add', params })
}

// 编辑授权记录
export function authorizationEdit(params: any) {
    return request.post({ url: '/verify.authorization/edit', params })
}

// 删除授权记录
export function authorizationDelete(params: any) {
    return request.post({ url: '/verify.authorization/delete', params })
}

// 批量导入授权记录
export function authorizationImport(params: any) {
    return request.post({ url: '/verify.authorization/import', params })
}

// 批量导出授权记录
export function authorizationExport(params: any) {
    return request.get({ url: '/verify.authorization/export', params })
}
