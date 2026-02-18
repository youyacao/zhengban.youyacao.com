import request from '@/utils/request'

// 产品系列列表
export function productSeriesLists(params: any) {
    return request.get({ url: '/verify.productSeries/lists', params }, { ignoreCancelToken: true })
}

// 产品系列详情
export function productSeriesDetail(params: any) {
    return request.get({ url: '/verify.productSeries/detail', params })
}

// 添加产品系列
export function productSeriesAdd(params: any) {
    return request.post({ url: '/verify.productSeries/add', params })
}

// 编辑产品系列
export function productSeriesEdit(params: any) {
    return request.post({ url: '/verify.productSeries/edit', params })
}

// 删除产品系列
export function productSeriesDelete(params: any) {
    return request.post({ url: '/verify.productSeries/delete', params })
}
