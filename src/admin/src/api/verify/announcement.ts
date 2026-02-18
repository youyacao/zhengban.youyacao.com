import request from '@/utils/request'

// 公告列表
export function announcementLists(params: any) {
    return request.get({ url: '/verify.announcement/lists', params }, { ignoreCancelToken: true })
}

// 公告详情
export function announcementDetail(params: any) {
    return request.get({ url: '/verify.announcement/detail', params })
}

// 添加公告
export function announcementAdd(params: any) {
    return request.post({ url: '/verify.announcement/add', params })
}

// 编辑公告
export function announcementEdit(params: any) {
    return request.post({ url: '/verify.announcement/edit', params })
}

// 删除公告
export function announcementDelete(params: any) {
    return request.post({ url: '/verify.announcement/delete', params })
}
