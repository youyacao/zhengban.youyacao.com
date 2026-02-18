<template>
    <div class="field-template-lists">
        <el-card class="!border-none" shadow="never">
            <el-form ref="formRef" class="mb-[-16px]" :model="queryParams" :inline="true">
                <el-form-item class="w-[280px]" label="字段名称">
                    <el-input
                        v-model="queryParams.field_name"
                        placeholder="请输入字段名称"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="字段标识">
                    <el-input
                        v-model="queryParams.field_key"
                        placeholder="请输入字段标识"
                        clearable
                        @keyup.enter="resetPage"
                    />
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
                <el-form-item class="w-[280px]" label="字段类型">
                    <el-select v-model="queryParams.field_type" placeholder="请选择" clearable>
                        <el-option label="全部" value="" />
                        <el-option label="字符串" value="string" />
                        <el-option label="URL" value="url" />
                        <el-option label="数字" value="number" />
                        <el-option label="日期" value="date" />
                        <el-option label="单选" value="select" />
                        <el-option label="多选" value="multiselect" />
                        <el-option label="图片" value="image" />
                        <el-option label="文件" value="file" />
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
                <router-link :to="'/verify/field_template/edit'">
                    <el-button type="primary">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增字段模板
                    </el-button>
                </router-link>
            </div>
            <el-table size="large" v-loading="pager.loading" :data="pager.lists">
                <el-table-column label="ID" prop="id" min-width="60" />
                <el-table-column label="字段名称" prop="field_name" min-width="120" show-tooltip-when-overflow />
                <el-table-column label="字段标识" prop="field_key" min-width="120" show-tooltip-when-overflow />
                <el-table-column label="字段类型" min-width="100">
                    <template #default="{ row }">
                        {{ fieldTypeMap[row.field_type] || row.field_type }}
                    </template>
                </el-table-column>
                <el-table-column label="产品系列" prop="series_name" min-width="120" show-tooltip-when-overflow />
                <el-table-column label="是否必填" min-width="90">
                    <template #default="{ row }">
                        <el-tag v-if="row.is_required" type="success">是</el-tag>
                        <el-tag v-else type="info">否</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="前端展示" min-width="90">
                    <template #default="{ row }">
                        <el-tag v-if="row.is_frontend_show" type="success">是</el-tag>
                        <el-tag v-else type="info">否</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="参与查询" min-width="90">
                    <template #default="{ row }">
                        <el-tag v-if="row.is_queryable" type="success">是</el-tag>
                        <el-tag v-else type="info">否</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="排序" prop="sort" min-width="70" />
                <el-table-column label="创建时间" prop="create_time" min-width="170" />
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button type="primary" link>
                            <router-link
                                :to="{
                                    path: '/verify/field_template/edit',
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
import { fieldTemplateLists, fieldTemplateDelete } from '@/api/verify/fieldTemplate'
import { productSeriesLists } from '@/api/verify/productSeries'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'

const fieldTypeMap: Record<string, string> = {
    string: '字符串',
    url: 'URL',
    number: '数字',
    date: '日期',
    select: '单选',
    multiselect: '多选',
    image: '图片',
    file: '文件'
}

const queryParams = reactive({
    field_name: '',
    field_key: '',
    series_id: '',
    field_type: ''
})

const seriesList = ref<any[]>([])

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: fieldTemplateLists,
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
    await feedback.confirm('确定要删除该字段模板？')
    await fieldTemplateDelete({ id })
    getLists()
}

getSeriesList()

onActivated(() => {
    getLists()
})

getLists()
</script>
