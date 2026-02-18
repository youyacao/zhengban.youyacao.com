<template>
    <div class="order-lists">
        <el-card class="!border-none" shadow="never">
            <el-form ref="formRef" class="mb-[-16px]" :model="queryParams" :inline="true">
                <el-form-item class="w-[280px]" label="订单编号">
                    <el-input
                        v-model="queryParams.order_sn"
                        placeholder="请输入订单编号"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="联系人">
                    <el-input
                        v-model="queryParams.contact_name"
                        placeholder="请输入联系人"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="联系电话">
                    <el-input
                        v-model="queryParams.contact_phone"
                        placeholder="请输入联系电话"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="订单状态">
                    <el-select v-model="queryParams.order_status" placeholder="请选择" clearable>
                        <el-option label="全部" value="" />
                        <el-option label="待支付" :value="0" />
                        <el-option label="已支付待审核" :value="1" />
                        <el-option label="已完成" :value="2" />
                        <el-option label="已拒绝" :value="3" />
                        <el-option label="已取消" :value="4" />
                    </el-select>
                </el-form-item>
                <el-form-item class="w-[280px]" label="产品系列">
                    <el-select v-model="queryParams.series_id" placeholder="请选择" clearable>
                        <el-option label="全部" value="" />
                        <el-option
                            v-for="item in seriesList"
                            :key="item.id"
                            :label="item.name"
                            :value="item.id"
                        />
                    </el-select>
                </el-form-item>
                <el-form-item>
                    <el-button type="primary" @click="resetPage">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
                </el-form-item>
            </el-form>
        </el-card>
        <el-card class="!border-none mt-4" shadow="never">
            <el-table size="large" v-loading="pager.loading" :data="pager.lists">
                <el-table-column label="ID" prop="id" min-width="60" />
                <el-table-column label="订单编号" prop="order_sn" min-width="180" show-tooltip-when-overflow />
                <el-table-column label="联系人" prop="contact_name" min-width="100" />
                <el-table-column label="联系电话" prop="contact_phone" min-width="130" />
                <el-table-column label="产品系列" prop="series_name" min-width="120" show-tooltip-when-overflow />
                <el-table-column label="套餐名称" prop="package_name" min-width="120" show-tooltip-when-overflow />
                <el-table-column label="订单金额" min-width="100">
                    <template #default="{ row }">
                        ¥{{ row.order_amount }}
                    </template>
                </el-table-column>
                <el-table-column label="订单状态" min-width="120">
                    <template #default="{ row }">
                        <el-tag v-if="row.order_status === 0" type="info">待支付</el-tag>
                        <el-tag v-else-if="row.order_status === 1" type="warning">已支付待审核</el-tag>
                        <el-tag v-else-if="row.order_status === 2" type="success">已完成</el-tag>
                        <el-tag v-else-if="row.order_status === 3" type="danger">已拒绝</el-tag>
                        <el-tag v-else-if="row.order_status === 4" type="info">已取消</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="支付时间" prop="pay_time" min-width="170" />
                <el-table-column label="创建时间" prop="create_time" min-width="170" />
                <el-table-column label="操作" width="80" fixed="right">
                    <template #default="{ row }">
                        <el-button type="primary" link>
                            <router-link
                                :to="{
                                    path: '/verify/order/detail',
                                    query: { id: row.id }
                                }"
                            >
                                详情
                            </router-link>
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>
            <div class="flex justify-end mt-4">
                <pagination v-model="pager" @change="getLists" />
            </div>
        </el-card>
    </div>
</template>

<script lang="ts" setup>
import { orderLists } from '@/api/verify/order'
import { productSeriesLists } from '@/api/verify/productSeries'
import { usePaging } from '@/hooks/usePaging'

const queryParams = reactive({
    order_sn: '',
    contact_name: '',
    contact_phone: '',
    order_status: '',
    series_id: ''
})

const seriesList = ref<any[]>([])

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: orderLists,
    params: queryParams
})

const getSeriesList = async () => {
    try {
        const res = await productSeriesLists({ page_no: 1, page_size: 100 })
        seriesList.value = res?.lists || []
    } catch (e) {
        // ignore
    }
}

getSeriesList()

onActivated(() => {
    getLists()
})

getLists()
</script>