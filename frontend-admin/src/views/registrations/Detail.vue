<template>
  <div class="registration-detail">
    <div class="page-header">
      <el-button link @click="router.back()">
        <el-icon><ArrowLeft /></el-icon>
        返回
      </el-button>
      <h1 class="page-title">报名详情</h1>
    </div>
    
    <div class="detail-content" v-if="registration">
      <!-- 订单信息 -->
      <div class="info-card card">
        <div class="card-header">订单信息</div>
        <div class="card-body">
          <el-descriptions :column="2" border>
            <el-descriptions-item label="订单号">
              <span class="order-no">{{ registration.order_no }}</span>
            </el-descriptions-item>
            <el-descriptions-item label="支付状态">
              <el-tag :type="getStatusType(registration.payment_status)">
                {{ getStatusText(registration.payment_status) }}
              </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="活动名称">{{ registration.activity_title }}</el-descriptions-item>
            <el-descriptions-item label="套餐">{{ registration.package_name }}</el-descriptions-item>
            <el-descriptions-item label="金额">
              <span class="amount">¥{{ registration.amount.toFixed(2) }}</span>
            </el-descriptions-item>
            <el-descriptions-item label="报名时间">{{ formatDate(registration.created_at) }}</el-descriptions-item>
            <el-descriptions-item label="支付时间">
              {{ registration.paid_at ? formatDate(registration.paid_at) : '-' }}
            </el-descriptions-item>
            <el-descriptions-item label="微信交易号">
              {{ registration.wechat_transaction_id || '-' }}
            </el-descriptions-item>
            <el-descriptions-item label="IP地址">{{ registration.ip_address }}</el-descriptions-item>
          </el-descriptions>
        </div>
      </div>
      
      <!-- 报名信息 -->
      <div class="info-card card">
        <div class="card-header">报名信息</div>
        <div class="card-body">
          <el-descriptions :column="2" border>
            <el-descriptions-item
              v-for="(value, key) in registration.form_data"
              :key="key"
              :label="getFieldLabel(key)"
            >
              {{ formatFieldValue(value) }}
            </el-descriptions-item>
          </el-descriptions>
          <el-empty v-if="Object.keys(registration.form_data || {}).length === 0" description="无报名信息" />
        </div>
      </div>
      
      <!-- 退款信息 -->
      <div class="info-card card" v-if="registration.payment_status === 'refunded'">
        <div class="card-header">退款信息</div>
        <div class="card-body">
          <el-descriptions :column="2" border>
            <el-descriptions-item label="退款金额">
              <span class="amount">¥{{ (registration.refund_amount || 0).toFixed(2) }}</span>
            </el-descriptions-item>
            <el-descriptions-item label="退款时间">
              {{ registration.refund_at ? formatDate(registration.refund_at) : '-' }}
            </el-descriptions-item>
            <el-descriptions-item label="退款原因" :span="2">
              {{ registration.refund_reason || '-' }}
            </el-descriptions-item>
          </el-descriptions>
        </div>
      </div>
      
      <!-- 操作按钮 -->
      <div class="action-bar" v-if="registration.payment_status === 'paid'">
        <el-button type="danger" @click="handleRefund">申请退款</el-button>
      </div>
    </div>
    
    <el-empty v-else-if="!loading" description="报名记录不存在" />
    
    <!-- 退款弹窗 -->
    <el-dialog v-model="refundDialogVisible" title="申请退款" width="500px">
      <el-form :model="refundForm" label-width="80px">
        <el-form-item label="退款金额">
          <el-input-number
            v-model="refundForm.amount"
            :min="0"
            :max="registration?.amount || 0"
            :precision="2"
          />
          <span style="margin-left: 8px">元 (最多 ¥{{ (registration?.amount || 0).toFixed(2) }})</span>
        </el-form-item>
        <el-form-item label="退款原因">
          <el-input v-model="refundForm.reason" type="textarea" :rows="3" placeholder="请输入退款原因" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="refundDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="refunding" @click="confirmRefund">确认退款</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import { getRegistration, updateRegistrationStatus, type Registration } from '@/api/registration'
import dayjs from 'dayjs'

const router = useRouter()
const route = useRoute()

const registrationId = Number(route.params.id)

const loading = ref(false)
const registration = ref<Registration | null>(null)

// 退款
const refundDialogVisible = ref(false)
const refunding = ref(false)
const refundForm = reactive({
  amount: 0,
  reason: '',
})

onMounted(async () => {
  await fetchRegistration()
})

async function fetchRegistration() {
  loading.value = true
  try {
    const res = await getRegistration(registrationId)
    registration.value = res.data
    refundForm.amount = res.data.amount
  } catch (error) {
    ElMessage.error('获取报名详情失败')
  } finally {
    loading.value = false
  }
}

function formatDate(date: string) {
  return dayjs(date).format('YYYY-MM-DD HH:mm:ss')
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

function getFieldLabel(key: string) {
  const labels: Record<string, string> = {
    name: '姓名',
    phone: '手机号',
    email: '邮箱',
    company: '公司',
    position: '职位',
    id_card: '身份证号',
    parent_name: '家长姓名',
    child_name: '孩子姓名',
    child_age: '孩子年龄',
  }
  return labels[key] || key
}

function formatFieldValue(value: any) {
  if (Array.isArray(value)) {
    return value.join('、')
  }
  return value
}

function handleRefund() {
  refundDialogVisible.value = true
}

async function confirmRefund() {
  if (!registration.value) return
  
  if (!refundForm.amount || refundForm.amount <= 0) {
    ElMessage.warning('请输入退款金额')
    return
  }
  if (refundForm.amount > registration.value.amount) {
    ElMessage.warning('退款金额不能超过订单金额')
    return
  }
  
  refunding.value = true
  try {
    await updateRegistrationStatus(registration.value.id, {
      payment_status: 'refunded',
      refund_amount: refundForm.amount,
      refund_reason: refundForm.reason,
    })
    ElMessage.success('退款申请已提交')
    refundDialogVisible.value = false
    fetchRegistration()
  } catch (error) {
    // 错误已处理
  } finally {
    refunding.value = false
  }
}
</script>

<style scoped lang="scss">
.registration-detail {
  max-width: 900px;
  margin: 0 auto;
}

.page-header {
  margin-bottom: var(--spacing-6);
  
  .page-title {
    font-size: var(--text-xl);
    font-weight: var(--font-bold);
    color: var(--color-gray-900);
    margin-top: var(--spacing-2);
  }
}

.info-card {
  margin-bottom: var(--spacing-6);
  
  .order-no {
    font-family: var(--font-mono);
    font-weight: var(--font-semibold);
  }
  
  .amount {
    color: var(--color-error);
    font-weight: var(--font-bold);
    font-size: var(--text-lg);
  }
}

.action-bar {
  display: flex;
  justify-content: flex-end;
  gap: var(--spacing-3);
}
</style>
