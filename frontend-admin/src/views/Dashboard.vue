<template>
  <div class="dashboard">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900 mb-1">仪表盘</h1>
      <p class="text-gray-500 text-sm">欢迎回来，{{ authStore.user?.real_name || authStore.user?.username }}</p>
    </div>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
      <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #3B82F6 0%, #60A5FA 100%)">
          <el-icon :size="24"><Calendar /></el-icon>
        </div>
        <div class="stat-content">
          <div class="stat-value">{{ stats?.activities?.total || 0 }}</div>
          <div class="stat-label">活动总数</div>
        </div>
        <div class="stat-footer">
          <span class="stat-change positive">{{ stats?.activities?.published || 0 }} 进行中</span>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #10B981 0%, #34D399 100%)">
          <el-icon :size="24"><Document /></el-icon>
        </div>
        <div class="stat-content">
          <div class="stat-value">{{ stats?.registrations?.total || 0 }}</div>
          <div class="stat-label">报名总数</div>
        </div>
        <div class="stat-footer">
          <span class="stat-change positive">+{{ stats?.registrations?.today_new || 0 }} 今日新增</span>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%)">
          <el-icon :size="24"><Coin /></el-icon>
        </div>
        <div class="stat-content">
          <div class="stat-value">¥{{ formatMoney(stats?.revenue?.total || 0) }}</div>
          <div class="stat-label">累计收入</div>
        </div>
        <div class="stat-footer">
          <span class="stat-change positive">+¥{{ formatMoney(stats?.revenue?.today || 0) }} 今日</span>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #8B5CF6 0%, #A78BFA 100%)">
          <el-icon :size="24"><TrendCharts /></el-icon>
        </div>
        <div class="stat-content">
          <div class="stat-value">¥{{ formatMoney(stats?.revenue?.month || 0) }}</div>
          <div class="stat-label">本月收入</div>
        </div>
        <div class="stat-footer">
          <span class="stat-change">{{ stats?.registrations?.paid || 0 }} 已支付</span>
        </div>
      </div>
    </div>
    
    <!-- 图表和列表 -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 content-grid">
      <div class="chart-card card">
        <div class="card-header">
          <span>近7天趋势</span>
        </div>
        <div class="card-body">
          <div ref="chartRef" class="chart-container"></div>
        </div>
      </div>
      
      <div class="recent-card card">
        <div class="card-header">
          <span>最近报名</span>
          <el-button type="primary" link @click="router.push('/registrations')">
            查看全部
          </el-button>
        </div>
        <div class="card-body">
          <div class="recent-list">
            <div
              v-for="item in stats?.recent_registrations?.slice(0, 5)"
              :key="item.id"
              class="recent-item"
            >
              <div class="item-info">
                <div class="item-title">{{ getFormName(item.form_data) }}</div>
                <div class="item-desc">{{ item.activity_title }} - {{ item.package_name }}</div>
              </div>
              <div class="item-right">
                <div class="item-amount">¥{{ item.amount }}</div>
                <el-tag :type="getStatusType(item.payment_status)" size="small">
                  {{ getStatusText(item.payment_status) }}
                </el-tag>
              </div>
            </div>
            
            <el-empty v-if="!stats?.recent_registrations?.length" description="暂无报名数据" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getDashboardStats, type DashboardStats } from '@/api/dashboard'
import * as echarts from 'echarts'

const router = useRouter()
const authStore = useAuthStore()

const stats = ref<DashboardStats | null>(null)
const chartRef = ref<HTMLElement>()
let chart: echarts.ECharts | null = null

onMounted(async () => {
  await fetchStats()
  initChart()
  window.addEventListener('resize', handleResize)
})

onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
  chart?.dispose()
})

async function fetchStats() {
  try {
    const res = await getDashboardStats()
    stats.value = res.data
  } catch (error) {
    console.error('获取统计数据失败', error)
  }
}

function initChart() {
  if (!chartRef.value || !stats.value?.daily_trend) return
  
  chart = echarts.init(chartRef.value)
  
  const dates = stats.value.daily_trend.map(item => item.date.slice(5))
  const registrations = stats.value.daily_trend.map(item => item.registrations)
  const revenues = stats.value.daily_trend.map(item => item.revenue)
  
  chart.setOption({
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
    },
    legend: {
      data: ['报名数', '收入(元)'],
      bottom: 0,
    },
    grid: {
      left: '3%',
      right: '4%',
      bottom: '15%',
      top: '10%',
      containLabel: true,
    },
    xAxis: {
      type: 'category',
      data: dates,
      axisLine: { lineStyle: { color: '#E2E8F0' } },
      axisLabel: { color: '#64748B' },
    },
    yAxis: [
      {
        type: 'value',
        name: '报名数',
        axisLine: { show: false },
        axisTick: { show: false },
        splitLine: { lineStyle: { color: '#F1F5F9' } },
        axisLabel: { color: '#64748B' },
      },
      {
        type: 'value',
        name: '收入(元)',
        axisLine: { show: false },
        axisTick: { show: false },
        splitLine: { show: false },
        axisLabel: { color: '#64748B' },
      },
    ],
    series: [
      {
        name: '报名数',
        type: 'bar',
        data: registrations,
        itemStyle: {
          color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
            { offset: 0, color: '#3B82F6' },
            { offset: 1, color: '#60A5FA' },
          ]),
          borderRadius: [4, 4, 0, 0],
        },
        barWidth: '40%',
      },
      {
        name: '收入(元)',
        type: 'line',
        yAxisIndex: 1,
        data: revenues,
        smooth: true,
        lineStyle: { color: '#10B981', width: 3 },
        itemStyle: { color: '#10B981' },
        areaStyle: {
          color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
            { offset: 0, color: 'rgba(16, 185, 129, 0.2)' },
            { offset: 1, color: 'rgba(16, 185, 129, 0)' },
          ]),
        },
      },
    ],
  })
}

function handleResize() {
  chart?.resize()
}

function formatMoney(value: number) {
  if (value >= 10000) {
    return (value / 10000).toFixed(2) + '万'
  }
  return value.toFixed(2)
}

function getFormName(formData: Record<string, any>) {
  return formData?.name || formData?.parent_name || '匿名用户'
}

function getStatusType(status: string) {
  const map: Record<string, string> = {
    paid: 'success',
    pending: 'warning',
    cancelled: 'info',
    refunded: 'danger',
  }
  return map[status] || 'info'
}

function getStatusText(status: string) {
  const map: Record<string, string> = {
    paid: '已支付',
    pending: '待支付',
    cancelled: '已取消',
    refunded: '已退款',
    closed: '已关闭',
  }
  return map[status] || status
}
</script>

<style scoped lang="scss">
.dashboard {
  animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

.page-header {
  margin-bottom: var(--spacing-6);
  
  .page-title {
    font-size: var(--text-2xl);
    font-weight: var(--font-bold);
    color: var(--color-gray-900);
    margin-bottom: var(--spacing-1);
  }
  
  .page-desc {
    color: var(--color-gray-500);
  }
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: var(--spacing-6);
  margin-bottom: var(--spacing-6);
  
  @media (max-width: 1200px) {
    grid-template-columns: repeat(2, 1fr);
  }
  
  @media (max-width: 640px) {
    grid-template-columns: 1fr;
  }
}

.stat-card {
  background: white;
  border-radius: var(--radius-xl);
  padding: var(--spacing-6);
  box-shadow: var(--shadow-sm);
  border: 1px solid var(--color-gray-100);
  display: flex;
  flex-direction: column;
  gap: var(--spacing-4);
  transition: all var(--duration-normal) var(--ease-in-out);
  
  &:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
  }
  
  .stat-icon {
    width: 48px;
    height: 48px;
    border-radius: var(--radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
  }
  
  .stat-content {
    .stat-value {
      font-size: var(--text-2xl);
      font-weight: var(--font-bold);
      color: var(--color-gray-900);
    }
    
    .stat-label {
      font-size: var(--text-sm);
      color: var(--color-gray-500);
      margin-top: var(--spacing-1);
    }
  }
  
  .stat-footer {
    padding-top: var(--spacing-3);
    border-top: 1px solid var(--color-gray-100);
    
    .stat-change {
      font-size: var(--text-sm);
      color: var(--color-gray-500);
      
      &.positive {
        color: var(--color-success);
      }
    }
  }
}

.content-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: var(--spacing-6);
  
  @media (max-width: 1200px) {
    grid-template-columns: 1fr;
  }
}

.chart-card {
  .chart-container {
    height: 350px;
  }
}

.recent-card {
  .recent-list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-4);
  }
  
  .recent-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--spacing-3);
    border-radius: var(--radius-md);
    transition: background-color var(--duration-fast);
    
    &:hover {
      background-color: var(--color-gray-50);
    }
    
    .item-info {
      .item-title {
        font-weight: var(--font-medium);
        color: var(--color-gray-800);
        margin-bottom: var(--spacing-1);
      }
      
      .item-desc {
        font-size: var(--text-xs);
        color: var(--color-gray-500);
      }
    }
    
    .item-right {
      text-align: right;
      
      .item-amount {
        font-weight: var(--font-semibold);
        color: var(--color-gray-900);
        margin-bottom: var(--spacing-1);
      }
    }
  }
}
</style>
