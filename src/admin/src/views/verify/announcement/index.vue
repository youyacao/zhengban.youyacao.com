<template>
    <div class="announcement-lists">
        <el-card class="!border-none" shadow="never">
            <el-form ref="formRef" class="mb-[-16px]" :model="queryParams" :inline="true">
                <el-form-item class="w-[280px]" label="公告标题">
                    <el-input
                        v-model="queryParams.title"
                        placeholder="请输入公告标题"
                        clearable
                        @keyup.enter="resetPage"
                    />
                </el-form-item>
                <el-form-item class="w-[280px]" label="公告类型">
                    <el-select v-model="queryParams.type" placeholder="请选择" clearable>
                        <el-option label="全部" value="" />
                        <el-option label="系统公告" :value="1" />
                        <el-option label="安全通告" :value="2" />
                        <el-option label="版本更新" :value="3" />
                        <el-option label="售后政策" :value="4" />
                    </el-select>
                </el-form-item>
                <el-form-item class="w-[280px]" label="发布状态">
                    <el-select v-model="queryParams.is_show" placeholder="请选择" clearable>
                        <el-option label="全部" value="" />
                        <el-option label="已发布" :value="1" />
                        <el-option label="未发布" :value="0" />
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
                <router-link :to="'/verify/announcement/edit'">
                    <el-button type="primary">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增公告
                    </el-button>
                </router-link>
            </div>
            <el-table size="large" v-loading="pager.loading" :data="pager.lists">
                <el-table-column label="ID" prop="id" min-width="60" />
                <el-table-column label="公告标题" prop="title" min-width="200" show-tooltip-when-overflow />
                <el-table-column label="公告类型" min-width="100">
                    <template #default="{ row }">
                        {{ typeMap[row.type] || '未知' }}
                    </template>
                </el-table-column>
                <el-table-column label="置顶" min-width="80">
                    <template #default="{ row }">
                        <el-tag v-if="row.is_top === 1" type="warning">是</el-tag>
                        <el-tag v-else type="info">否</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="发布状态" min-width="90">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.is_show"
                            :active-value="1"
                            :inactive-value="0"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column label="排序" prop="sort" min-width="70" />
                <el-table-column label="创建时间" prop="create_time" min-width="170" />
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button type="primary" link>
                            <router-link
                                :to="{
                                    path: '/verify/announcement/edit',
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
import { announcementLists, announcementDelete, announcementEdit } from '@/api/verify/announcement'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'

const typeMap: Record<number, string> = {
    1: '系统公告',
    2: '安全通告',
    3: '版本更新',
    4: '售后政策'
}

const queryParams = reactive({
    title: '',
    type: '',
    is_show: ''
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: announcementLists,
    params: queryParams
})

const handleStatusChange = async (row: any) => {
    try {
        await announcementEdit({ id: row.id, is_show: row.is_show })
    } catch (e) {
        row.is_show = row.is_show === 1 ? 0 : 1
    }
}

const handleDelete = async (id: number) => {
    await feedback.confirm('确定要删除该公告？')
    await announcementDelete({ id })
    getLists()
}

onActivated(() => {
    getLists()
})

getLists()
</script>