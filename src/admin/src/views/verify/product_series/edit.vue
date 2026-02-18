<template>
    <div class="product-series-edit">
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
                <el-form-item label="系列名称" prop="name">
                    <div class="w-80">
                        <el-input v-model="formData.name" placeholder="请输入系列名称" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="简介" prop="description">
                    <div class="w-80">
                        <el-input
                            v-model="formData.description"
                            type="textarea"
                            :rows="3"
                            placeholder="请输入简介"
                        />
                    </div>
                </el-form-item>
                <el-form-item label="封面图" prop="image">
                    <material-picker v-model="formData.image" />
                </el-form-item>
                <el-form-item label="详情内容" prop="content">
                    <editor v-model="formData.content" :height="400" />
                </el-form-item>
                <el-form-item label="排序" prop="sort">
                    <el-input-number v-model="formData.sort" :min="0" :max="9999" />
                </el-form-item>
                <el-form-item label="上架状态" prop="is_show">
                    <el-switch
                        v-model="formData.is_show"
                        :active-value="1"
                        :inactive-value="0"
                    />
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
    productSeriesAdd,
    productSeriesEdit,
    productSeriesDetail
} from '@/api/verify/productSeries'
import useMultipleTabs from '@/hooks/useMultipleTabs'

const route = useRoute()
const router = useRouter()
const { removeTab } = useMultipleTabs()
const formRef = shallowRef<FormInstance>()

const formData = reactive({
    id: '',
    name: '',
    description: '',
    image: '',
    content: '',
    sort: 0,
    is_show: 1
})

const rules = reactive({
    name: [{ required: true, message: '请输入系列名称', trigger: 'blur' }]
})

const getDetails = async () => {
    const data = await productSeriesDetail({ id: route.query.id })
    Object.keys(formData).forEach((key) => {
        if (data[key] !== undefined) {
            ;(formData as any)[key] = data[key]
        }
    })
}

const handleSave = async () => {
    await formRef.value?.validate()
    if (route.query.id) {
        await productSeriesEdit(formData)
    } else {
        await productSeriesAdd(formData)
    }
    removeTab()
    router.back()
}

route.query.id && getDetails()
</script>
