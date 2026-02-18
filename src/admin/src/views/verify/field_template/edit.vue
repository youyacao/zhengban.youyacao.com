<template>
    <div class="field-template-edit">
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
                <el-form-item label="字段名称" prop="field_name">
                    <div class="w-80">
                        <el-input v-model="formData.field_name" placeholder="请输入字段名称" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="字段标识" prop="field_key">
                    <div class="w-80">
                        <el-input v-model="formData.field_key" placeholder="请输入字段标识（英文）" clearable />
                    </div>
                </el-form-item>
                <el-form-item label="字段类型" prop="field_type">
                    <el-select
                        class="w-80"
                        v-model="formData.field_type"
                        placeholder="请选择字段类型"
                        @change="handleFieldTypeChange"
                    >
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
                <!-- 选项配置：仅在单选/多选时显示 -->
                <el-form-item
                    v-if="showOptions"
                    label="选项配置"
                    prop="options"
                >
                    <div class="w-80">
                        <div class="mb-2">
                            <el-tag
                                v-for="(tag, index) in optionTags"
                                :key="index"
                                class="mr-2 mb-2"
                                closable
                                @close="handleRemoveOption(index)"
                            >
                                {{ tag }}
                            </el-tag>
                        </div>
                        <el-input
                            v-model="newOption"
                            placeholder="输入选项后按回车添加"
                            clearable
                            @keyup.enter="handleAddOption"
                        >
                            <template #append>
                                <el-button @click="handleAddOption">添加</el-button>
                            </template>
                        </el-input>
                    </div>
                </el-form-item>
                <el-form-item label="是否必填" prop="is_required">
                    <el-switch
                        v-model="formData.is_required"
                        :active-value="1"
                        :inactive-value="0"
                    />
                </el-form-item>
                <el-form-item label="前端展示" prop="is_frontend_show">
                    <el-switch
                        v-model="formData.is_frontend_show"
                        :active-value="1"
                        :inactive-value="0"
                    />
                </el-form-item>
                <el-form-item label="参与查询" prop="is_queryable">
                    <el-switch
                        v-model="formData.is_queryable"
                        :active-value="1"
                        :inactive-value="0"
                    />
                </el-form-item>
                <el-form-item label="脱敏规则" prop="desensitize_rule">
                    <el-select class="w-80" v-model="formData.desensitize_rule" placeholder="请选择脱敏规则">
                        <el-option label="全显" value="full" />
                        <el-option label="部分隐藏" value="partial" />
                    </el-select>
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
    fieldTemplateAdd,
    fieldTemplateEdit,
    fieldTemplateDetail
} from '@/api/verify/fieldTemplate'
import { productSeriesLists } from '@/api/verify/productSeries'
import useMultipleTabs from '@/hooks/useMultipleTabs'

const route = useRoute()
const router = useRouter()
const { removeTab } = useMultipleTabs()
const formRef = shallowRef<FormInstance>()

const formData = reactive<Record<string, any>>({
    id: '',
    series_id: '',
    field_name: '',
    field_key: '',
    field_type: '',
    is_required: 0,
    is_frontend_show: 1,
    is_queryable: 0,
    desensitize_rule: 'full',
    options: '',
    sort: 0
})

const rules = reactive({
    series_id: [{ required: true, message: '请选择产品系列', trigger: 'change' }],
    field_name: [{ required: true, message: '请输入字段名称', trigger: 'blur' }],
    field_key: [{ required: true, message: '请输入字段标识', trigger: 'blur' }],
    field_type: [{ required: true, message: '请选择字段类型', trigger: 'change' }]
})

const seriesList = ref<any[]>([])
const optionTags = ref<string[]>([])
const newOption = ref('')

const showOptions = computed(() => {
    return formData.field_type === 'select' || formData.field_type === 'multiselect'
})

const getSeriesList = async () => {
    try {
        const res = await productSeriesLists({ page_no: 1, page_size: 100 })
        seriesList.value = res?.lists || []
    } catch (e) {
        // ignore
    }
}

const handleFieldTypeChange = () => {
    if (!showOptions.value) {
        optionTags.value = []
        formData.options = ''
    }
}

const handleAddOption = () => {
    const val = newOption.value.trim()
    if (!val) return
    if (optionTags.value.includes(val)) {
        newOption.value = ''
        return
    }
    optionTags.value.push(val)
    newOption.value = ''
    formData.options = JSON.stringify(optionTags.value)
}

const handleRemoveOption = (index: number) => {
    optionTags.value.splice(index, 1)
    formData.options = JSON.stringify(optionTags.value)
}

const getDetails = async () => {
    const data = await fieldTemplateDetail({ id: route.query.id })
    Object.keys(formData).forEach((key) => {
        if (data[key] !== undefined) {
            formData[key] = data[key]
        }
    })
    // Parse options into tags
    if (data.options) {
        try {
            const parsed = typeof data.options === 'string' ? JSON.parse(data.options) : data.options
            if (Array.isArray(parsed)) {
                optionTags.value = parsed
            }
        } catch {
            optionTags.value = []
        }
    }
}

const handleSave = async () => {
    await formRef.value?.validate()
    const params = { ...formData }
    if (showOptions.value) {
        params.options = JSON.stringify(optionTags.value)
    } else {
        params.options = ''
    }
    if (route.query.id) {
        await fieldTemplateEdit(params)
    } else {
        await fieldTemplateAdd(params)
    }
    removeTab()
    router.back()
}

getSeriesList()
route.query.id && getDetails()
</script>
