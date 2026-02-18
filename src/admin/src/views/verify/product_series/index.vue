<template>
    <div class="product-series-lists">
        <el-card class="!border-none" shadow="never">
            <el-form ref="formRef" class="mb-[-16px]" :model="queryParams" :inline="true">
                <el-form-item class="w-[280px]" label="系列名称">
                    <el-input
                        v-model="queryParams.name"
                        placeholder="请输入系列名称"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="上架状态">
                    <el-select v-model="queryParams.is_show" placeholder="请选择" clearable>
                        <el-option label="全部" value="" />
                        <el-option label="上架" :value="1" />
                        <el-option label="下架" :value="0" />
                    </el-select>
                </el-form-item>
                <el-form-item>
                    <el-button type="primary" @click="resetPage">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
                </el-form-item>
            </el-form>
        </el-card>
        <el-card class="!border-none mt-4" shadow="never">
            <div class="flex items-center mb-4">
                <router-link :to="'/verify/product_series/edit'">
                    <el-button type="primary">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增产品系列
                    </el-button>
                </router-link>
            </div>
            <el-table size="large" v-loading="pager.loading" :data="pager.lists">
                <el-table-column label="ID" prop="id" min-width="60" />
                <el-table-column label="系列名称" prop="name" min-width="150" show-tooltip-when-overflow />
                <el-table-column label="简介" prop="description" min-width="200" show-tooltip-when-overflow />
                <el-table-column label="封面图" min-width="100">
                    <template #default="{ row }">
                        <el-image
                            v-if="row.image"
                            :src="row.image"
                            class="w-[50px] h-[50px] rounded"
                            fit="cover"
                            :preview-src-list="[row.image]"
                            preview-teleported
                        />
                        <span v-else>-</span>
                    </template>
                </el-table-column>
                <el-table-column label="排序" prop="sort" min-width="70" />
                <el-table-column label="上架状态" min-width="90">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.is_show"
                            :active-value="1"
                            :inactive-value="0"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column label="创建时间" prop="create_time" min-width="170" />
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button type="primary" link>
                            <router-link
                                :to="{
                                    path: '/verify/product_series/edit',
                                    query: { id: row.id }
                                }"
                            >
                                编辑
                            </router-link>
                        </el-button>
                        <el-button type="danger" link @click="handleDelete(row.id)">
                            删除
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
import {
    productSeriesLists,
    productSeriesDelete,
    productSeriesEdit
} from '@/api/verify/productSeries'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'

const queryParams = reactive({
    name: '',
    is_show: ''
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: productSeriesLists,
    params: queryParams
})

const handleStatusChange = async (row: any) => {
    try {
        await productSeriesEdit({ id: row.id, is_show: row.is_show })
    } catch (e) {
        row.is_show = row.is_show === 1 ? 0 : 1
    }
}

const handleDelete = async (id: number) => {
    await feedback.confirm('确定要删除该产品系列？')
    await productSeriesDelete({ id })
    getLists()
}

onActivated(() => {
    getLists()
})

getLists()
</script>
