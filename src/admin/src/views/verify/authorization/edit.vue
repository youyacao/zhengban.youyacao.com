<template>
    <div class="authorization-edit">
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
                        @change="handleSeriesChange"
                    >
                        <el-option
                            v-for="item in seriesList"
                            :key="item.id"
                            :label="item.name"
                            :value="item.id"
                        />
                    </el-select>
                </el-form-item>
                <el-form-item label="产品名称" prop="product_name">
                    <el-select
                        class="w-80"
                        v-model="formData.product_name"
                        placeholder="请选择产品名称"
                        clearable
                        :disabled="!formData.series_id"
                    >
                        <el-option
                            v-for="item in packageList"
                            :key="item.id"
                            :label="item.name"
                            :value="item.name"
                        />
                    </el-select>
                </el-form-item>
                <el-form-item label="授权主体" prop="auth_subject">
                    <div class="w-80">
                        <el-input v-model="formData.auth_subject" placeholder="请输入授权主体" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="绑定域名" prop="domain">
                    <div class="w-80">
                        <el-input v-model="formData.domain" placeholder="请输入绑定域名" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="企业名称" prop="company_name">
                    <div class="w-80">
                        <el-input v-model="formData.company_name" placeholder="请输入企业名称" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="个人名" prop="person_name">
                    <div class="w-80">
                        <el-input v-model="formData.person_name" placeholder="请输入个人名" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="品牌名" prop="brand_name">
                    <div class="w-80">
                        <el-input v-model="formData.brand_name" placeholder="请输入品牌名" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="授权状态" prop="auth_status">
                    <el-select class="w-80" v-model="formData.auth_status" placeholder="请选择授权状态">
                        <el-option label="正常" :value="1" />
                        <el-option label="过期" :value="2" />
                        <el-option label="撤销" :value="3" />
                        <el-option label="迁移中" :value="4" />
                    </el-select>
                </el-form-item>
                <el-form-item label="授权开始时间" prop="auth_start_time">
                    <el-date-picker
                        class="w-80"
                        v-model="formData.auth_start_time"
                        type="date"
                        placeholder="请选择授权开始时间"
                        value-format="YYYY-MM-DD"
                    />
                </el-form-item>
                <el-form-item label="授权结束时间" prop="auth_end_time">
                    <div>
                        <el-date-picker
                            class="w-80"
                            v-model="formData.auth_end_time"
                            type="date"
                            placeholder="请选择授权结束时间"
                            value-format="YYYY-MM-DD"
                            :disabled="formData.is_permanent"
                        />
                        <el-checkbox v-model="formData.is_permanent" class="ml-3" @change="handlePermanentChange">
                            永久授权
                        </el-checkbox>
                    </div>
                </el-form-item>
                <el-form-item label="备注" prop="remark">
                    <div class="w-80">
                        <el-input
                            v-model="formData.remark"
                            type="textarea"
                            :autosize="{ minRows: 3, maxRows: 6 }"
                            placeholder="请输入备注"
                            clearable
                        />
                    </div>
                </el-form-item>

                <!-- 动态自定义字段 -->
                <template v-if="fieldTemplates.length > 0">
                    <el-divider content-position="left">自定义字段</el-divider>
                    <template v-for="field in fieldTemplates" :key="field.id">
                        <el-form-item
                            :label="field.field_name"
                            :prop="'custom_fields.' + field.field_key"
                            :rules="field.is_required ? [{ required: true, message: '请填写' + field.field_name, trigger: 'blur' }] : []"
                        >
                            <!-- 字符串/URL -->
                            <div class="w-80" v-if="field.field_type === 'string' || field.field_type === 'url'">
                                <el-input
                                    v-model="formData.custom_fields[field.field_key]"
                                    :placeholder="'请输入' + field.field_name"
                                    clearable
                                />
                            </div>
                            <!-- 数字 -->
                            <el-input-number
                                v-else-if="field.field_type === 'number'"
                                v-model="formData.custom_fields[field.field_key]"
                                :placeholder="'请输入' + field.field_name"
                            />
                            <!-- 日期 -->
                            <el-date-picker
                                v-else-if="field.field_type === 'date'"
                                class="w-80"
                                v-model="formData.custom_fields[field.field_key]"
                                type="date"
                                :placeholder="'请选择' + field.field_name"
                                value-format="YYYY-MM-DD"
                            />
                            <!-- 单选 -->
                            <el-select
                                v-else-if="field.field_type === 'select'"
                                class="w-80"
                                v-model="formData.custom_fields[field.field_key]"
                                :placeholder="'请选择' + field.field_name"
                                clearable
                            >
                                <el-option
                                    v-for="opt in parseOptions(field.options)"
                                    :key="opt"
                                    :label="opt"
                                    :value="opt"
                                />
                            </el-select>
                            <!-- 多选 -->
                            <el-select
                                v-else-if="field.field_type === 'multiselect'"
                                class="w-80"
                                v-model="formData.custom_fields[field.field_key]"
                                :placeholder="'请选择' + field.field_name"
                                multiple
                                clearable
                            >
                                <el-option
                                    v-for="opt in parseOptions(field.options)"
                                    :key="opt"
                                    :label="opt"
                                    :value="opt"
                                />
                            </el-select>
                            <!-- 图片 -->
                            <material-picker
                                v-else-if="field.field_type === 'image'"
                                v-model="formData.custom_fields[field.field_key]"
                                :limit="1"
                            />
                            <!-- 文件 -->
                            <material-picker
                                v-else-if="field.field_type === 'file'"
                                v-model="formData.custom_fields[field.field_key]"
                                :limit="1"
                                type="file"
                            />
                        </el-form-item>
                    </template>
                </template>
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
    authorizationAdd,
    authorizationEdit,
    authorizationDetail
} from '@/api/verify/authorization'
import { productSeriesLists } from '@/api/verify/productSeries'
import { packageLists } from '@/api/verify/package'
import { fieldTemplateLists } from '@/api/verify/fieldTemplate'
import useMultipleTabs from '@/hooks/useMultipleTabs'

const route = useRoute()
const router = useRouter()
const { removeTab } = useMultipleTabs()
const formRef = shallowRef<FormInstance>()

const formData = reactive<Record<string, any>>({
    id: '',
    series_id: '',
    product_name: '',
    auth_subject: '',
    domain: '',
    company_name: '',
    person_name: '',
    brand_name: '',
    auth_status: 1,
    auth_start_time: '',
    auth_end_time: '',
    remark: '',
    is_permanent: false,
    custom_fields: {} as Record<string, any>
})

const rules = reactive({
    series_id: [{ required: true, message: '请选择产品系列', trigger: 'change' }],
    product_name: [{ required: true, message: '请输入产品名称', trigger: 'blur' }],
    auth_status: [{ required: true, message: '请选择授权状态', trigger: 'change' }],
    auth_start_time: [{ required: true, message: '请选择授权开始时间', trigger: 'change' }]
})

const seriesList = ref<any[]>([])
const packageList = ref<any[]>([])
const fieldTemplates = ref<any[]>([])

const getSeriesList = async () => {
    try {
        const res = await productSeriesLists({ page_no: 1, page_size: 100 })
        seriesList.value = res?.lists || []
    } catch (e) {
        // ignore
    }
}

const handleSeriesChange = async (seriesId: number | string) => {
    formData.custom_fields = {}
    formData.product_name = ''
    packageList.value = []
    if (!seriesId) {
        fieldTemplates.value = []
        return
    }
    await Promise.all([loadFieldTemplates(seriesId), loadPackageList(seriesId)])
}

const loadFieldTemplates = async (seriesId: number | string) => {
    try {
        const res = await fieldTemplateLists({ series_id: seriesId, page_no: 1, page_size: 200 })
        fieldTemplates.value = res?.lists || []
    } catch (e) {
        fieldTemplates.value = []
    }
}

const loadPackageList = async (seriesId: number | string) => {
    try {
        const res = await packageLists({ series_id: seriesId, page_no: 1, page_size: 100 })
        packageList.value = res?.lists || []
    } catch (e) {
        packageList.value = []
    }
}

const parseOptions = (options: string | any[] | null): string[] => {
    if (!options) return []
    if (Array.isArray(options)) return options
    try {
        const parsed = JSON.parse(options)
        return Array.isArray(parsed) ? parsed : []
    } catch {
        return []
    }
}

const handlePermanentChange = (val: boolean) => {
    if (val) {
        formData.auth_end_time = ''
    }
}

const getDetails = async () => {
    const data = await authorizationDetail({ id: route.query.id })
    Object.keys(formData).forEach((key) => {
        if (key === 'custom_fields') return
        if (data[key] !== undefined) {
            formData[key] = data[key]
        }
    })
    // Convert timestamps to date strings for date picker
    if (formData.auth_start_time && typeof formData.auth_start_time === 'number' && formData.auth_start_time > 0) {
        const d = new Date(formData.auth_start_time * 1000)
        formData.auth_start_time = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
    }
    // Handle permanent authorization
    if (data.auth_end_time === 0 || data.auth_end_time === '0') {
        formData.is_permanent = true
        formData.auth_end_time = ''
    } else if (formData.auth_end_time && typeof formData.auth_end_time === 'number' && formData.auth_end_time > 0) {
        const d = new Date(formData.auth_end_time * 1000)
        formData.auth_end_time = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
    }
    // Load field templates for the series
    if (data.series_id) {
        await Promise.all([loadFieldTemplates(data.series_id), loadPackageList(data.series_id)])
        // Populate custom field values
        const fvList = data.fieldValues || data.field_values
        if (fvList && Array.isArray(fvList)) {
            const customFields: Record<string, any> = {}
            fvList.forEach((fv: any) => {
                const tpl = fv.template
                const template = tpl || fieldTemplates.value.find((t: any) => t.id === fv.template_id)
                if (template) {
                    let value = fv.field_value
                    if (template.field_type === 'multiselect' && typeof value === 'string') {
                        try { value = JSON.parse(value) } catch { /* keep as string */ }
                    }
                    customFields[template.field_key] = value
                }
            })
            formData.custom_fields = customFields
        }
    }
}

const handleSave = async () => {
    await formRef.value?.validate()
    const params: Record<string, any> = { ...formData }
    // Convert date strings to unix timestamps
    if (params.auth_start_time && typeof params.auth_start_time === 'string') {
        params.auth_start_time = Math.floor(new Date(params.auth_start_time).getTime() / 1000)
    }
    if (params.auth_end_time && typeof params.auth_end_time === 'string') {
        params.auth_end_time = Math.floor(new Date(params.auth_end_time).getTime() / 1000)
    }
    // Convert permanent to auth_end_time = 0
    if (formData.is_permanent) {
        params.auth_end_time = 0
    }
    delete params.is_permanent
    // Convert custom_fields (key-value) to field_values array [{template_id, field_value}]
    const fieldValues: { template_id: number; field_value: string }[] = []
    for (const [key, value] of Object.entries(formData.custom_fields)) {
        const template = fieldTemplates.value.find((t: any) => t.field_key === key)
        if (template) {
            fieldValues.push({
                template_id: template.id,
                field_value: Array.isArray(value) ? JSON.stringify(value) : String(value ?? '')
            })
        }
    }
    params.field_values = fieldValues
    delete params.custom_fields

    if (route.query.id) {
        await authorizationEdit(params)
    } else {
        await authorizationAdd(params)
    }
    removeTab()
    router.back()
}

getSeriesList()
route.query.id && getDetails()
</script>
