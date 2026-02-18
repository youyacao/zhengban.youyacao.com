import request from '@/utils/request'

// 字段模板列表
export function fieldTemplateLists(params: any) {
    return request.get({ url: '/verify.fieldTemplate/lists', params }, { ignoreCancelToken: true })
}

// 字段模板详情
export function fieldTemplateDetail(params: any) {
    return request.get({ url: '/verify.fieldTemplate/detail', params })
}

// 添加字段模板
export function fieldTemplateAdd(params: any) {
    return request.post({ url: '/verify.fieldTemplate/add', params })
}

// 编辑字段模板
export function fieldTemplateEdit(params: any) {
    return request.post({ url: '/verify.fieldTemplate/edit', params })
}

// 删除字段模板
export function fieldTemplateDelete(params: any) {
    return request.post({ url: '/verify.fieldTemplate/delete', params })
}
