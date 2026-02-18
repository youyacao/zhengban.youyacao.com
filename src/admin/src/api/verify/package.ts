import request from '@/utils/request'

// 套餐列表
export function packageLists(params: any) {
    return request.get({ url: '/verify.package/lists', params }, { ignoreCancelToken: true })
}

// 套餐详情
export function packageDetail(params: any) {
    return request.get({ url: '/verify.package/detail', params })
}

// 添加套餐
export function packageAdd(params: any) {
    return request.post({ url: '/verify.package/add', params })
}

// 编辑套餐
export function packageEdit(params: any) {
    return request.post({ url: '/verify.package/edit', params })
}

// 删除套餐
export function packageDelete(params: any) {
    return request.post({ url: '/verify.package/delete', params })
}
