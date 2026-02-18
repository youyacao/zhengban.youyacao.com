<template>
    <div class="verify-workbench">
        <!-- 统计卡片 -->
        <el-row :gutter="16" class="mb-4">
            <el-col :xs="12" :sm="6">
                <el-card class="!border-none stat-card" shadow="never">
                    <div class="flex items-center">
                        <div class="stat-icon bg-blue-50 text-blue-500">
                            <el-icon :size="28"><Document /></el-icon>
                        </div>
                        <div class="ml-4">
                            <div class="stat-value">{{ dashboardData.total_auth }}</div>
                            <div class="stat-label">授权总数</div>
                        </div>
                    </div>
                </el-card>
            </el-col>
            <el-col :xs="12" :sm="6">
                <el-card class="!border-none stat-card" shadow="never">
                    <div class="flex items-center">
                        <div class="stat-icon bg-green-50 text-green-500">
                            <el-icon :size="28"><Search /></el-icon>
                        </div>
                        <div class="ml-4">
                            <div class="stat-value">{{ dashboardData.today_query }}</div>
                            <div class="stat-label">今日查询</div>
                        </div>
                    </div>
                </el-card>
            </el-col>
            <el-col :xs="12" :sm="6">
                <el-card class="!border-none stat-card" shadow="never">
                    <div class="flex items-center">
                        <div class="stat-icon bg-orange-50 text-orange-500">
                            <el-icon :size="28"><TrendCharts /></el-icon>
                        </div>
                        <div class="ml-4">
                            <div class="stat-value">{{ dashboardData.hit_rate }}%</div>
                            <div class="stat-label">命中率</div>
                        </div>
                    </div>
                </el-card>
            </el-col>
            <el-col :xs="12" :sm="6">
                <el-card class="!border-none stat-card" shadow="never">
                    <div class="flex items-center">
                        <div class="stat-icon bg-purple-50 text-purple-500">
                            <el-icon :size="28"><Wallet /></el-icon>
                        </div>
                        <div class="ml-4">
                            <div class="stat-value">¥{{ dashboardData.total_order_amount }}</div>
                            <div class="stat-label">订单总额</div>
                        </div>
                    </div>
                </el-card>
            </el-col>
        </el-row>

        <!-- 趋势图表 -->
        <el-card class="!border-none mb-4" shadow="never">
            <template #header>
                <div class="flex items-center justify-between">
                    <span class="card-title">近7日趋势</span>
                    <div class="text-tx-secondary text-xs">
                        今日授权: {{ dashboardData.today_auth }} | 今日订单: {{ dashboardData.today_order }}
                    </div>
                </div>
            </template>
            <v-charts
                style="height: 350px"
                :option="trendOption"
                :autoresize="true"
            />
        </el-card>

        <!-- 最近记录 -->
        <el-row :gutter="16">
            <el-col :xs="24" :lg="12">
                <el-card class="!border-none mb-4 lg:mb-0" shadow="never">
                    <template #header>
                        <span class="card-title">最近授权记录</span>
                    </template>
                    <el-table size="large" :data="dashboardData.recent_records">
                        <el-table-column label="授权编号" prop="auth_no" min-width="140" show-tooltip-when-overflow />
                        <el-table-column label="产品名称" prop="product_name" min-width="120" show-tooltip-when-overflow />
                        <el-table-column label="授权主体" prop="auth_subject" min-width="120" show-tooltip-when-overflow />
                        <el-table-column label="状态" min-width="80">
                            <template #default="{ row }">
                                <el-tag v-if="row.auth_status === 1" type="success">正常</el-tag>
                                <el-tag v-else-if="row.auth_status === 2" type="warning">过期</el-tag>
                                <el-tag v-else-if="row.auth_status === 3" type="danger">撤销</el-tag>
                                <el-tag v-else-if="row.auth_status === 4" type="info">迁移中</el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column label="创建时间" prop="create_time" min-width="160" />
                    </el-table>
                </el-card>
            </el-col>
            <el-col :xs="24" :lg="12">
                <el-card class="!border-none" shadow="never">
                    <template #header>
                        <span class="card-title">最近订单</span>
                    </template>
                    <el-table size="large" :data="dashboardData.recent_orders">
                        <el-table-column label="订单编号" prop="order_sn" min-width="140" show-tooltip-when-overflow />
                        <el-table-column label="联系人" prop="contact_name" min-width="100" />
                        <el-table-column label="金额" min-width="90">
                            <template #default="{ row }">
                                ¥{{ row.order_amount }}
                            </template>
                        </el-table-column>
                        <el-table-column label="状态" min-width="100">
                            <template #default="{ row }">
                                <el-tag v-if="row.order_status === 0" type="info">待支付</el-tag>
                                <el-tag v-else-if="row.order_status === 1" type="warning">待审核</el-tag>
                                <el-tag v-else-if="row.order_status === 2" type="success">已完成</el-tag>
                                <el-tag v-else-if="row.order_status === 3" type="danger">已拒绝</el-tag>
                                <el-tag v-else-if="row.order_status === 4" type="info">已取消</el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column label="创建时间" prop="create_time" min-width="160" />
                    </el-table>
                </el-card>
            </el-col>
        </el-row>
    </div>
</template>

<script lang="ts" setup>
import vCharts from 'vue-echarts'
import { Document, Search, TrendCharts, Wallet } from '@element-plus/icons-vue'
import { workbenchIndex } from '@/api/verify/workbench'
import useSettingStore from '@/stores/modules/setting'

const settingStore = useSettingStore()

const dashboardData = reactive({
    total_auth: 0,
    today_query: 0,
    hit_rate: '0.00',
    total_order_amount: '0.00',
    today_auth: 0,
    today_order: 0,
    recent_records: [] as any[],
    recent_orders: [] as any[]
})

const trendOption = reactive({
    xAxis: {
        type: 'category',
        data: [] as string[]
    },
    yAxis: {
        type: 'value'
    },
    legend: {
        data: ['查询次数', '授权次数']
    },
    tooltip: {
        trigger: 'axis'
    },
    grid: {
        left: '3%',
        right: '4%',
        bottom: '3%',
        containLabel: true
    },
    series: [
        {
            name: '查询次数',
            data: [] as number[],
            type: 'line',
            smooth: true,
            color: settingStore.theme,
            lineStyle: {
                width: 2
            },
            areaStyle: {
                opacity: 0.1
            }
        },
        {
            name: '授权次数',
            data: [] as number[],
            type: 'line',
            smooth: true,
            color: '#67C23A',
            lineStyle: {
                width: 2
            },
            areaStyle: {
                opacity: 0.1
            }
        }
    ]
})

const getData = async () => {
    try {
        const res = await workbenchIndex()
        dashboardData.total_auth = res.total_auth ?? 0
        dashboardData.today_query = res.today_query ?? 0
        dashboardData.hit_rate = res.hit_rate ?? '0.00'
        dashboardData.total_order_amount = res.total_order_amount ?? '0.00'
        dashboardData.today_auth = res.today_auth ?? 0
        dashboardData.today_order = res.today_order ?? 0
        dashboardData.recent_records = res.recent_records ?? []
        dashboardData.recent_orders = res.recent_orders ?? []

        // 更新趋势图数据
        trendOption.xAxis.data = res.trends?.dates ?? []
        trendOption.series[0].data = res.trends?.query_counts ?? []
        trendOption.series[1].data = res.trends?.auth_counts ?? []
    } catch (err) {
        console.log('err', err)
    }
}

onMounted(() => {
    getData()
})
</script>

<style lang="scss" scoped>
.stat-card {
    .stat-icon {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .stat-value {
        font-size: 24px;
        font-weight: 600;
        line-height: 1.4;
        color: var(--el-text-color-primary);
    }
    .stat-label {
        font-size: 13px;
        color: var(--el-text-color-secondary);
        margin-top: 2px;
    }
}
</style>
