<template>
    <div>
        <!-- 授权发放设置 -->
        <el-card shadow="never" class="!border-none mb-4">
            <template #header>
                <span class="font-extrabold text-lg">授权发放设置</span>
            </template>
            <el-form :model="formData" label-width="140px">
                <el-form-item label="授权发放模式">
                    <div>
                        <el-radio-group v-model="formData.verify_auth_mode">
                            <el-radio value="auto">自动发放</el-radio>
                            <el-radio value="manual">人工审核</el-radio>
                        </el-radio-group>
                        <div class="form-tips">
                            自动发放：支付成功后自动生成授权记录；人工审核：支付成功后需管理员审核通过才生成授权记录
                        </div>
                    </div>
                </el-form-item>
            </el-form>
        </el-card>

        <!-- 客服联系方式 -->
        <el-card shadow="never" class="!border-none mb-4">
            <template #header>
                <span class="font-extrabold text-lg">客服联系方式</span>
            </template>
            <el-form :model="formData" label-width="140px">
                <el-form-item label="客服电话">
                    <el-input
                        v-model="formData.verify_contact_phone"
                        placeholder="请输入客服电话"
                        clearable
                    />
                </el-form-item>
                <el-form-item label="客服邮箱">
                    <el-input
                        v-model="formData.verify_contact_email"
                        placeholder="请输入客服邮箱"
                        clearable
                    />
                </el-form-item>
                <el-form-item label="客服微信">
                    <el-input
                        v-model="formData.verify_contact_wechat"
                        placeholder="请输入客服微信"
                        clearable
                    />
                </el-form-item>
            </el-form>
        </el-card>

        <!-- 品牌信息 -->
        <el-card shadow="never" class="!border-none mb-4">
            <template #header>
                <span class="font-extrabold text-lg">品牌信息</span>
            </template>
            <el-form :model="formData" label-width="140px">
                <el-form-item label="品牌名称">
                    <el-input
                        v-model="formData.verify_brand_name"
                        placeholder="请输入品牌名称"
                        clearable
                    />
                </el-form-item>
                <el-form-item label="品牌Logo">
                    <material-picker v-model="formData.verify_brand_logo" />
                </el-form-item>
                <el-form-item label="品牌描述">
                    <el-input
                        v-model="formData.verify_brand_description"
                        type="textarea"
                        :rows="4"
                        placeholder="请输入品牌描述"
                    />
                </el-form-item>
            </el-form>
        </el-card>

        <!-- 正版验证Logo -->
        <el-card shadow="never" class="!border-none mb-4">
            <template #header>
                <span class="font-extrabold text-lg">正版验证Logo</span>
            </template>
            <el-form :model="formData" label-width="140px">
                <el-form-item label="Logo压缩包下载地址">
                    <el-input
                        v-model="formData.verify_logo_download_url"
                        placeholder="请输入正版验证Logo压缩包的下载地址"
                        clearable
                    />
                    <div class="form-tips">
                        用户在正版授权查询结果页面可下载此Logo压缩包，部署在其网站底部展示正版验证标识
                    </div>
                </el-form-item>
            </el-form>
        </el-card>

        <footer-btns>
            <el-button type="primary" @click="handleSave">保存</el-button>
        </footer-btns>
    </div>
</template>

<script lang="ts" setup>
import { getConfig, setConfig } from '@/api/verify/setting'

const formData = reactive({
    verify_auth_mode: 'auto',
    verify_contact_phone: '',
    verify_contact_email: '',
    verify_contact_wechat: '',
    verify_brand_name: '',
    verify_brand_logo: '',
    verify_brand_description: '',
    verify_logo_download_url: ''
})

const getData = async () => {
    const data = await getConfig()
    Object.assign(formData, data)
}

const handleSave = async () => {
    await setConfig(formData)
    getData()
}

onMounted(() => {
    getData()
})
</script>
