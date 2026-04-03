<template>
  <div class="registrations-page">
    <div class="page-header">
      <div>
        <h1 class="page-title">报名管理</h1>
        <p class="page-desc">查看和管理所有报名记录</p>
      </div>
      <el-dropdown @command="handleExport">
        <el-button type="primary">
          <el-icon><Download /></el-icon>
          导出数据
          <el-icon class="el-icon--right"><ArrowDown /></el-icon>
        </el-button>
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item command="xlsx">导出 Excel</el-dropdown-item>
            <el-dropdown-item command="csv">导出 CSV</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </div>
    
    <!-- 筛选栏 -->
    <div class="filter-bar card">
      <el-form :model="filters" inline>
        <el-form-item label="支付状态">
          <el-select v-model="filters.payment_status" placeholder="全部" clearable style="width: 120px">
            <el-option label="待支付" value="pending" />
            <el-option label="已支付" value="paid" />
            <el-option label="已取消" value="cancelled" />
            <el-option label="已退款" value="refunded" />
          </el-select>
        </el-form-item>
        <el-form-item label="订单号">
          <el-input v-model="filters.order_no" placeholder="输入订单号" clearable style="width: 180px" />
        </el-form-item>
        <el-form-item label="日期范围">
          <el-date-picker
            v-model="dateRange"
            type="daterange"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
            style="width: 240px"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="fetchData">查询</el-button>
          <el-button @click="resetFilters">重置</el-button>
        </el-form-item>
      </el-form>
    </div>
    
    <!-- 数据表格 -->
    <div class="table-card card">
      <el-table :data="list" v-loading="loading" stripe>
        <el-table-column prop="order_no" label="订单号" width="180">
          <template #default="{ row }">
            <el-button type="primary" link @click="router.push(`/registrations/${row.id}`)">
              {{ row.order_no }}
            </el-button>
          </template>
        </el-table-column>
        
        <el-table-column label="报名人" min-width="120">
          <template #default="{ row }">
            {{ getFormName(row.form_data) }}
          </template>
        </el-table-column>
        
        <el-table-column prop="activity_title" label="活动名称" min-width="160" show-overflow-tooltip />
        
        <el-table-column prop="package_name" label="套餐" width="120" />
        
        <el-table-column prop="amount" label="金额" width="110" align="right">
          <template #default="{ row }">
            <span class="amount-cell">
              ¥{{ formatAmount(row.amount) }}
            </span>
          </template>
        </el-table-column>
        
        <el-table-column prop="payment_status" label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getStatusType(row.payment_status)" size="small">
              {{ getStatusText(row.payment_status) }}
            </el-tag>
          </template>
        </el-table-column>
        
        <el-table-column prop="created_at" label="报名时间" width="172">
          <template #default="{ row }">
            {{ formatDate(row.created_at) }}
          </template>
        </el-table-column>
        
        <el-table-column label="操作" width="140" align="center">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="router.push(`/registrations/${row.id}`)">
              详情
            </el-button>
            <el-button
              v-if="row.payment_status === 'pending'"
              type="warning" link size="small"
              @click="handleCancel(row)"
            >
              取消
            </el-button>
          </template>
        </el-table-column>
      </el-table>
      
      <div class="table-footer">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.page_size"
          :total="total"
          :page-sizes="[10, 20, 50, 100]"
          layout="total, sizes, prev, pager, next, jumper"
          @change="fetchData"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  getRegistrations,
  updateRegistrationStatus,
  exportRegistrations,
  type Registration,
} from '@/api/registration'
import dayjs from 'dayjs'

const router = useRouter()

const loading = ref(false)
const list = ref<Registration[]>([])
const total = ref(0)

const filters = reactive({
  payment_status: '',
  order_no: '',
})

const dateRange = ref<[string, string] | null>(null)

const pagination = reactive({
  page: 1,
  page_size: 20,
})

onMounted(() => {
  fetchData()
})

async function fetchData() {
  loading.value = true
  try {
    const params = {
      ...filters,
      ...pagination,
      start_date: dateRange.value?.[0],
      end_date: dateRange.value?.[1],
    }
    
    const res = await getRegistrations(params)
    list.value = res.data.items
    total.value = res.data.pagination.total
  } catch (error) {
    console.error('获取报名列表失败', error)
  } finally {
    loading.value = false
  }
}

function resetFilters() {
  filters.payment_status = ''
  filters.order_no = ''
  dateRange.value = null
  pagination.page = 1
  fetchData()
}

function formatDate(date: string) {
  return dayjs(date).format('YYYY-MM-DD HH:mm:ss')
}

function formatAmount(amount: number | string | null | undefined): string {
  const n = Number(amount)
  return (isNaN(n) ? 0 : n).toFixed(2)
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
    closed: 'info',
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

async function handleCancel(row: Registration) {
  try {
    await ElMessageBox.confirm('确定要取消该订单吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning',
    })
    
    await updateRegistrationStatus(row.id, { payment_status: 'cancelled' })
    ElMessage.success('取消成功')
    fetchData()
  } catch (error) {
    // 用户取消
  }
}

async function handleExport(format: 'xlsx' | 'csv') {
  try {
    const params = {
      ...filters,
      start_date: dateRange.value?.[0],
      end_date: dateRange.value?.[1],
    }
    const res = await exportRegistrations(params)
    const data = res.data
    if (!data || data.length === 0) {
      ElMessage.warning('没有可导出的数据')
      return
    }
    const exportData = data.map((item: Registration) => ({
      '订单号': item.order_no,
      '活动': item.activity_title,
      '套餐': item.package_name,
      '报名人': getFormName(item.form_data),
      '金额': item.amount,
      '状态': getStatusText(item.payment_status),
      '报名时间': item.created_at,
      '支付时间': item.paid_at || '',
    }))
    const baseName = `报名数据_${dayjs().format('YYYYMMDD_HHmmss')}`
    if (format === 'csv') {
      const headers = Object.keys(exportData[0])
      const BOM = '\uFEFF'
      const csv = [
        headers.join(','),
        ...exportData.map((row: Record<string, any>) =>
          headers.map(h => `"${String(row[h] ?? '').replace(/"/g, '""')}"`).join(',')
        ),
      ].join('\n')
      const blob = new Blob([BOM + csv], { type: 'text/csv;charset=utf-8' })
      const a = document.createElement('a')
      a.href = URL.createObjectURL(blob)
      a.download = `${baseName}.csv`
      a.click()
      URL.revokeObjectURL(a.href)
    } else {
      const XLSX = await import('xlsx')
      const ws = XLSX.utils.json_to_sheet(exportData)
      const wb = XLSX.utils.book_new()
      XLSX.utils.book_append_sheet(wb, ws, '报名数据')
      XLSX.writeFile(wb, `${baseName}.xlsx`)
    }
    ElMessage.success('导出成功')
  } catch (error) {
    ElMessage.error('导出失败')
    console.error(error)
  }
}
</script>

<style scoped lang="scss">
.registrations-page {
  animation: fadeIn 0.3s ease-out;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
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

.filter-bar {
  padding: var(--spacing-4) var(--spacing-6);
  margin-bottom: var(--spacing-6);
  
  :deep(.el-form-item) {
    margin-bottom: 0;
  }
}

.table-card {
  padding: var(--spacing-5);
  overflow-x: auto;
  
  :deep(.el-table) {
    min-width: 960px;
  }
  
  .amount-cell {
    color: var(--el-color-danger);
    font-weight: 600;
  }
  
  .table-footer {
    margin-top: var(--spacing-4);
    display: flex;
    justify-content: flex-end;
  }
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}
</style>
