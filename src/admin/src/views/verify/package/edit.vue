<template>
    <div class="package-edit">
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
                <el-form-item label="产品系列" prop="series_id">
                    <el-select
                        class="w-80"
                        v-model="formData.series_id"
                        placeholder="请选择产品系列"
                        clearable
                    >
                        <el-option
                            v-for="item in seriesList"
                            :key="item.id"
                            :label="item.name"
                            :value="item.id"
                        />
                    </el-select>
                </el-form-item>
                <el-form-item label="套餐名称" prop="name">
                    <div class="w-80">
                        <el-input v-model="formData.name" placeholder="请输入套餐名称" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="价格" prop="price">
                    <el-input-number
                        v-model="formData.price"
                        :min="0"
                        :precision="2"
                        :step="1"
                        controls-position="right"
                    />
                </el-form-item>
                <el-form-item label="授权类型" prop="auth_type">
                    <div class="w-80">
                        <el-input v-model="formData.auth_type" placeholder="如：按年/永久" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="授权范围" prop="auth_scope">
                    <div class="w-80">
                        <el-input v-model="formData.auth_scope" placeholder="如：1个域名/不限设备" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="功能描述" prop="description">
                    <div class="w-80">
                        <el-input
                            v-model="formData.description"
                            type="textarea"
                            :rows="4"
                            placeholder="请输入功能描述"
                        />
                    </div>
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
import { packageAdd, packageEdit, packageDetail } from '@/api/verify/package'
import { productSeriesLists } from '@/api/verify/productSeries'
import useMultipleTabs from '@/hooks/useMultipleTabs'

const route = useRoute()
const router = useRouter()
const { removeTab } = useMultipleTabs()
const formRef = shallowRef<FormInstance>()

const formData = reactive({
    id: '',
    series_id: '',
    name: '',
    price: 0,
    auth_type: '',
    auth_scope: '',
    description: '',
    sort: 0,
    is_show: 1
})

const rules = reactive({
    series_id: [{ required: true, message: '请选择产品系列', trigger: 'change' }],
    name: [{ required: true, message: '请输入套餐名称', trigger: 'blur' }],
    price: [{ required: true, message: '请输入价格', trigger: 'blur' }]
})

const seriesList = ref<any[]>([])

const getSeriesList = async () => {
    try {
        const res = await productSeriesLists({ page_no: 1, page_size: 100 })
        seriesList.value = res?.lists || []
    } catch (e) {
        // ignore
    }
}

const getDetails = async () => {
    const data = await packageDetail({ id: route.query.id })
    Object.keys(formData).forEach((key) => {
        if (data[key] !== undefined) {
            ;(formData as any)[key] = data[key]
        }
    })
}

const handleSave = async () => {
    await formRef.value?.validate()
    if (route.query.id) {
        await packageEdit(formData)
    } else {
        await packageAdd(formData)
    }
    removeTab()
    router.back()
}

getSeriesList()
route.query.id && getDetails()
</script>
