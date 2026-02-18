<template>
    <div class="announcement-edit">
        <el-card class="!border-none" shadow="never">
            <el-page-header :content="$route.meta.title" @back="$router.back()" />
        </el-card>
        <el-card class="mt-4 !border-none" shadow="never">
            <el-form
                ref="formRef"
                class="ls-form"
                :model="formData"
                label-width="120px"
                :rules="rules"
            >
                <el-form-item label="公告标题" prop="title">
                    <div class="w-80">
                        <el-input v-model="formData.title" placeholder="请输入公告标题" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="公告类型" prop="type">
                    <div class="w-80">
                        <el-select v-model="formData.type" placeholder="请选择公告类型">
                            <el-option label="系统公告" :value="1" />
                            <el-option label="安全通告" :value="2" />
                            <el-option label="版本更新" :value="3" />
                            <el-option label="售后政策" :value="4" />
                        </el-select>
                    </div>
                </el-form-item>
                <el-form-item label="公告内容" prop="content">
                    <editor v-model="formData.content" :height="400" />
                </el-form-item>
                <el-form-item label="置顶" prop="is_top">
                    <el-switch
                        v-model="formData.is_top"
                        :active-value="1"
                        :inactive-value="0"
                    />
                </el-form-item>
                <el-form-item label="发布状态" prop="is_show">
                    <el-switch
                        v-model="formData.is_show"
                        :active-value="1"
                        :inactive-value="0"
                    />
                </el-form-item>
                <el-form-item label="排序" prop="sort">
                    <el-input-number v-model="formData.sort" :min="0" :max="9999" />
                </el-form-item>
            </el-form>
        </el-card>
        <footer-btns>
            <el-button type="primary" @click="handleSave">保存</el-button>
        </footer-btns>
    </div>
</template>

<script lang="ts" setup>
import type { FormInstance } from 'element-plus'
import {
    announcementAdd,
    announcementEdit,
    announcementDetail
} from '@/api/verify/announcement'
import useMultipleTabs from '@/hooks/useMultipleTabs'

const route = useRoute()
const router = useRouter()
const { removeTab } = useMultipleTabs()
const formRef = shallowRef<FormInstance>()

const formData = reactive({
    id: '',
    title: '',
    type: 1,
    content: '',
    is_top: 0,
    is_show: 1,
    sort: 0
})

const rules = reactive({
    title: [{ required: true, message: '请输入公告标题', trigger: 'blur' }],
    type: [{ required: true, message: '请选择公告类型', trigger: 'change' }]
})

const getDetails = async () => {
    const data = await announcementDetail({ id: route.query.id })
    Object.keys(formData).forEach((key) => {
        if (data[key] !== undefined) {
            ;(formData as any)[key] = data[key]
        }
    })
}

const handleSave = async () => {
    await formRef.value?.validate()
    if (route.query.id) {
        await announcementEdit(formData)
    } else {
        await announcementAdd(formData)
    }
    removeTab()
    router.back()
}

route.query.id && getDetails()
</script>