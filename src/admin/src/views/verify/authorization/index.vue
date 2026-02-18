<template>
    <div class="authorization-lists">
        <el-card class="!border-none" shadow="never">
            <el-form ref="formRef" class="mb-[-16px]" :model="queryParams" :inline="true">
                <el-form-item class="w-[280px]" label="产品名称">
                    <el-input
                        v-model="queryParams.product_name"
                        placeholder="请输入产品名称"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="授权主体">
                    <el-input
                        v-model="queryParams.auth_subject"
                        placeholder="请输入授权主体"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="绑定域名">
                    <el-input
                        v-model="queryParams.domain"
                        placeholder="请输入绑定域名"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="企业名称">
                    <el-input
                        v-model="queryParams.company_name"
                        placeholder="请输入企业名称"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="授权状态">
                    <el-select v-model="queryParams.auth_status" placeholder="请选择" clearable>
                        <el-option label="全部" value="" />
                        <el-option label="正常" :value="1" />
                        <el-option label="过期" :value="2" />
                        <el-option label="撤销" :value="3" />
                        <el-option label="迁移中" :value="4" />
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
            <div class="flex items-center mb-4">
                <router-link :to="'/verify/authorization/edit'">
                    <el-button type="primary">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增授权记录
                    </el-button>
                </router-link>
                <el-upload
                    class="ml-3"
                    :action="''"
                    :show-file-list="false"
                    :before-upload="handleImport"
                    accept=".xlsx,.xls"
                >
                    <el-button type="success">
                        <template #icon><icon name="el-icon-Upload" /></template>
                        批量导入
                    </el-button>
                </el-upload>
                <el-button class="ml-3" type="warning" @click="handleExport">
                    <template #icon><icon name="el-icon-Download" /></template>
                    批量导出
                </el-button>
            </div>
            <el-table size="large" v-loading="pager.loading" :data="pager.lists">
                <el-table-column label="ID" prop="id" min-width="60" />
                <el-table-column label="授权编号" prop="auth_no" min-width="150" show-tooltip-when-overflow />
                <el-table-column label="产品名称" prop="product_name" min-width="140" show-tooltip-when-overflow />
                <el-table-column label="授权主体" prop="auth_subject" min-width="140" show-tooltip-when-overflow />
                <el-table-column label="绑定域名" prop="domain" min-width="160" show-tooltip-when-overflow />
                <el-table-column label="授权状态" min-width="100">
                    <template #default="{ row }">
                        <el-tag v-if="row.auth_status === 1" type="success">正常</el-tag>
                        <el-tag v-else-if="row.auth_status === 2" type="warning">过期</el-tag>
                        <el-tag v-else-if="row.auth_status === 3" type="danger">撤销</el-tag>
                        <el-tag v-else-if="row.auth_status === 4" type="info">迁移中</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="授权开始时间" prop="auth_start_time" min-width="170" />
                <el-table-column label="授权结束时间" min-width="170">
                    <template #default="{ row }">
                        {{ row.auth_end_time === '0' || row.auth_end_time === 0 ? '永久' : row.auth_end_time }}
                    </template>
                </el-table-column>
                <el-table-column label="创建时间" prop="create_time" min-width="170" />
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button type="primary" link>
                            <router-link
                                :to="{
                                    path: '/verify/authorization/edit',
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
    authorizationLists,
    authorizationDelete,
    authorizationImport,
    authorizationExport
} from '@/api/verify/authorization'
import { productSeriesLists } from '@/api/verify/productSeries'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import type { UploadRawFile } from 'element-plus'

const queryParams = reactive({
    product_name: '',
    auth_subject: '',
    domain: '',
    company_name: '',
    auth_status: '',
    series_id: ''
})

const seriesList = ref<any[]>([])

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: authorizationLists,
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

const handleDelete = async (id: number) => {
    await feedback.confirm('确定要删除该授权记录？')
    await authorizationDelete({ id })
    getLists()
}

const handleImport = async (file: UploadRawFile) => {
    try {
        const formData = new FormData()
        formData.append('file', file)
        await authorizationImport(formData)
        feedback.msgSuccess('导入成功')
        getLists()
    } catch (e) {
        // error handled by interceptor
    }
    return false
}

const handleExport = async () => {
    try {
        await authorizationExport(queryParams)
        feedback.msgSuccess('导出成功')
    } catch (e) {
        // error handled by interceptor
    }
}

getSeriesList()

onActivated(() => {
    getLists()
})

getLists()
</script>
