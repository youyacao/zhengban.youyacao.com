<template>
    <div class="order-detail">
        <el-card class="!border-none" shadow="never">
            <el-page-header content="订单详情" @back="$router.back()" />
        </el-card>
        <el-card class="mt-4 !border-none" shadow="never" v-loading="loading">
            <el-descriptions title="订单信息" :column="2" border>
                <el-descriptions-item label="订单编号">{{ detail.order_sn }}</el-descriptions-item>
                <el-descriptions-item label="联系人">{{ detail.contact_name }}</el-descriptions-item>
                <el-descriptions-item label="联系电话">{{ detail.contact_phone }}</el-descriptions-item>
                <el-descriptions-item label="联系邮箱">{{ detail.contact_email }}</el-descriptions-item>
                <el-descriptions-item label="产品系列">{{ detail.series_name }}</el-descriptions-item>
                <el-descriptions-item label="套餐名称">{{ detail.package_name }}</el-descriptions-item>
                <el-descriptions-item label="订单金额">¥{{ detail.order_amount }}</el-descriptions-item>
                <el-descriptions-item label="支付方式">{{ payWayText }}</el-descriptions-item>
                <el-descriptions-item label="支付状态">
                    <el-tag v-if="detail.pay_status === 1" type="success">已支付</el-tag>
                    <el-tag v-else type="info">未支付</el-tag>
                </el-descriptions-item>
                <el-descriptions-item label="订单状态">
                    <el-tag v-if="detail.order_status === 0" type="info">待支付</el-tag>
                    <el-tag v-else-if="detail.order_status === 1" type="warning">已支付待审核</el-tag>
                    <el-tag v-else-if="detail.order_status === 2" type="success">已完成</el-tag>
                    <el-tag v-else-if="detail.order_status === 3" type="danger">已拒绝</el-tag>
                    <el-tag v-else-if="detail.order_status === 4" type="info">已取消</el-tag>
                </el-descriptions-item>
                <el-descriptions-item label="支付时间">{{ detail.pay_time || '-' }}</el-descriptions-item>
                <el-descriptions-item label="创建时间">{{ detail.create_time }}</el-descriptions-item>
            </el-descriptions>

            <!-- 授权信息 -->
            <el-descriptions
                v-if="authInfoList.length"
                title="授权信息"
                :column="2"
                border
                class="mt-4"
            >
                <el-descriptions-item
                    v-for="item in authInfoList"
                    :key="item.key"
                    :label="item.key"
                >
                    {{ item.value }}
                </el-descriptions-item>
            </el-descriptions>

            <!-- 拒绝原因 -->
            <el-descriptions
                v-if="detail.order_status === 3 && detail.reject_reason"
                title="拒绝信息"
                :column="1"
                border
                class="mt-4"
            >
                <el-descriptions-item label="拒绝原因">
                    <span class="text-red-500">{{ detail.reject_reason }}</span>
                </el-descriptions-item>
            </el-descriptions>

            <!-- 关联授权记录 -->
            <div
                v-if="detail.order_status === 2 && detail.record_id > 0"
                class="mt-4"
            >
                <router-link
                    :to="{
                        path: '/verify/authorization/edit',
                        query: { id: detail.record_id }
                    }"
                >
                    <el-button type="primary" link>查看关联授权记录</el-button>
                </router-link>
            </div>

            <!-- 审核操作 -->
            <div v-if="detail.order_status === 1" class="mt-6 flex gap-3">
                <el-button type="success" @click="handleApprove">审核通过</el-button>
                <el-button type="danger" @click="showRejectDialog = true">审核拒绝</el-button>
            </div>
        </el-card>

        <!-- 拒绝原因弹窗 -->
        <el-dialog v-model="showRejectDialog" title="审核拒绝" width="500px">
            <el-form :model="rejectForm" label-width="80px">
                <el-form-item label="拒绝原因" required>
                    <el-input
                        v-model="rejectForm.reject_reason"
                        type="textarea"
                        :rows="4"
                        placeholder="请输入拒绝原因"
                    />
                </el-form-item>
            </el-form>
            <template #footer>
                <el-button @click="showRejectDialog = false">取消</el-button>
                <el-button type="primary" @click="handleReject">确定</el-button>
            </template>
        </el-dialog>
    </div>
</template>

<script lang="ts" setup>
import { orderDetail, orderAudit } from '@/api/verify/order'
import feedback from '@/utils/feedback'

const route = useRoute()
const loading = ref(false)
const detail = ref<any>({})
const showRejectDialog = ref(false)
const rejectForm = reactive({
    reject_reason: ''
})

const payWayMap: Record<number, string> = {
    1: '余额支付',
    2: '微信支付',
    3: '支付宝支付'
}

const payWayText = computed(() => {
    return payWayMap[detail.value.pay_way] || '-'
})

const authInfoList = computed(() => {
    if (!detail.value.auth_info) return []
    try {
        const info = typeof detail.value.auth_info === 'string'
            ? JSON.parse(detail.value.auth_info)
            : detail.value.auth_info
        return Object.entries(info).map(([key, value]) => ({ key, value }))
    } catch {
        return []
    }
})

const getDetail = async () => {
    loading.value = true
    try {
        const data = await orderDetail({ id: route.query.id })
        detail.value = data
    } finally {
        loading.value = false
    }
}

const handleApprove = async () => {
    await feedback.confirm('确定审核通过该订单？通过后将自动生成授权记录。')
    await orderAudit({ id: detail.value.id, action: 'approve' })
    feedback.msgSuccess('审核通过')
    getDetail()
}

const handleReject = async () => {
    if (!rejectForm.reject_reason.trim()) {
        feedback.msgError('请输入拒绝原因')
        return
    }
    await orderAudit({
        id: detail.value.id,
        action: 'reject',
        reject_reason: rejectForm.reject_reason
    })
    showRejectDialog.value = false
    feedback.msgSuccess('已拒绝')
    getDetail()
}

getDetail()
</script>