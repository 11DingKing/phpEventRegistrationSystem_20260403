<template>
  <div class="h5-order">
    <div v-if="loading" class="loading-wrap">
      <el-icon class="is-loading" :size="40"><Loading /></el-icon>
      <p>加载中...</p>
    </div>
    
    <div v-else-if="error" class="error-page">
      <el-icon :size="60" color="#909399"><WarningFilled /></el-icon>
      <h2>{{ error }}</h2>
      <el-button type="primary" @click="router.push('/')">返回首页</el-button>
    </div>
    
    <div v-else class="order-content">
      <!-- 报名/支付成功 -->
      <div v-if="order?.payment_status === 'paid'" class="result-card success">
        <el-icon :size="64" color="#67c23a"><CircleCheckFilled /></el-icon>
        <h2>{{ (Number(order?.amount) || 0) > 0 ? '支付成功' : '报名成功' }}</h2>
        <p class="order-no">订单号：{{ order?.order_no }}</p>
        <p v-if="(Number(order?.amount) || 0) > 0" class="amount">已支付 ¥{{ formatOrderAmount(order?.amount) }}</p>
        <el-button type="primary" @click="router.push('/')">完成</el-button>
      </div>
      
      <!-- 待支付 -->
      <div v-else class="result-card pending">
        <el-icon :size="64" color="#e6a23c"><Clock /></el-icon>
        <h2>待支付</h2>
        <p class="order-no">订单号：{{ order?.order_no }}</p>
        <p class="amount">应付金额：¥{{ formatOrderAmount(order?.amount) }}</p>
        
        <div class="pay-actions">
          <el-button
            v-if="isMockPay"
            type="primary"
            size="large"
            class="pay-btn"
            :loading="payLoading"
            @click="doMockPay"
          >
            模拟支付（Mock）
          </el-button>
          <el-button
            v-else-if="isWechat"
            type="primary"
            size="large"
            class="pay-btn"
            :loading="payLoading"
            @click="doWechatPay"
          >
            微信支付
          </el-button>
          <div v-else class="pay-tip">
            <p>请使用微信打开本页面完成支付</p>
            <p class="order-copy">订单号：{{ order?.order_no }}</p>
          </div>
        </div>
        
        <el-button link @click="router.push('/')">返回首页</el-button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import axios from 'axios'

const route = useRoute()
const router = useRouter()
const orderNo = route.params.orderNo as string

const loading = ref(true)
const error = ref('')
const order = ref<{ order_no: string; amount: number; payment_status: string; paid_at?: string } | null>(null)
const payLoading = ref(false)
let pollTimer: ReturnType<typeof setInterval> | null = null

const isWechat = ref(/MicroMessenger/i.test(navigator.userAgent))
const isMockPay = ref(false)

function formatOrderAmount(amount: unknown): string {
  const n = Number(amount)
  return (Number.isNaN(n) ? 0 : n).toFixed(2)
}

onMounted(async () => {
  await fetchOrder()
  await checkMockMode()
  const code = route.query.code as string
  if (code && orderNo && !isMockPay.value) {
    doWechatPayWithCode(code)
  }
})

onBeforeUnmount(() => {
  if (pollTimer) clearInterval(pollTimer)
})

async function fetchOrder() {
  loading.value = true
  error.value = ''
  try {
    const res = await axios.get(`/api/public/order/${orderNo}`)
    if (res.data.code === 200) {
      order.value = res.data.data
      if (order.value?.payment_status === 'pending') {
        startPolling()
      }
    } else {
      error.value = res.data.message || '订单不存在'
    }
  } catch (e: any) {
    if (e.response?.status === 404) {
      error.value = '订单不存在'
    } else {
      error.value = '获取订单失败'
    }
  } finally {
    loading.value = false
  }
}

function startPolling() {
  if (pollTimer) return
  pollTimer = setInterval(async () => {
    try {
      const res = await axios.get(`/api/public/order/${orderNo}`)
      if (res.data.code === 200 && res.data.data.payment_status === 'paid') {
        order.value = res.data.data
        if (pollTimer) {
          clearInterval(pollTimer)
          pollTimer = null
        }
      }
    } catch (_) {}
  }, 2000)
}

async function checkMockMode() {
  try {
    const res = await axios.get('/api/public/wechat/app-id')
    isMockPay.value = !!res.data?.data?.mock
  } catch (_) {
    isMockPay.value = false
  }
}

async function doMockPay() {
  if (!order.value || order.value.payment_status !== 'pending') return
  payLoading.value = true
  try {
    const res = await axios.post(`/api/public/pay/${orderNo}`, { openid: 'mock' })
    if (res.data.code === 200) {
      ElMessage.success('模拟支付成功')
      await fetchOrder()
    } else {
      ElMessage.error(res.data.message || '模拟支付失败')
    }
  } catch (e: any) {
    ElMessage.error(e.response?.data?.message || '模拟支付失败')
  } finally {
    payLoading.value = false
  }
}

async function doWechatPay() {
  if (!order.value || order.value.payment_status !== 'pending') return
  payLoading.value = true
  try {
    const appIdRes = await axios.get('/api/public/wechat/app-id')
    const appId = appIdRes.data?.data?.app_id
    if (!appId) {
      ElMessage.error('微信支付未配置')
      payLoading.value = false
      return
    }
    const redirectUri = encodeURIComponent(window.location.origin + window.location.pathname)
    const authUrl = `https://open.weixin.qq.com/connect/oauth2/authorize?appid=${appId}&redirect_uri=${redirectUri}&response_type=code&scope=snsapi_base&state=pay#wechat_redirect`
    window.location.href = authUrl
  } catch (e: any) {
    ElMessage.error(e.response?.data?.message || '获取配置失败')
  } finally {
    payLoading.value = false
  }
}

async function doWechatPayWithCode(code: string) {
  if (!code || !orderNo) return
  payLoading.value = true
  try {
    const openidRes = await axios.get(`/api/public/wechat/openid?code=${code}`)
    const openid = openidRes.data?.data?.openid
    if (!openid) {
      ElMessage.error('获取微信信息失败')
      payLoading.value = false
      return
    }
    const payRes = await axios.post(`/api/public/pay/${orderNo}`, { openid })
    if (payRes.data.code !== 200 || !payRes.data.data) {
      ElMessage.error(payRes.data.message || '发起支付失败')
      payLoading.value = false
      return
    }
    const payParams = payRes.data.data
    if (typeof (window as any).WeixinJSBridge === 'undefined') {
      ElMessage.warning('请使用微信打开')
      payLoading.value = false
      return
    }
    ;(window as any).WeixinJSBridge.invoke('getBrandWCPayRequest', {
      appId: payParams.appId,
      timeStamp: payParams.timeStamp,
      nonceStr: payParams.nonceStr,
      package: payParams.package,
      signType: payParams.signType || 'MD5',
      paySign: payParams.paySign,
    }, (res: any) => {
      payLoading.value = false
      if (res.err_msg === 'get_brand_wcpay_request:ok') {
        ElMessage.success('支付成功')
        fetchOrder()
      } else if (res.err_msg !== 'get_brand_wcpay_request:cancel') {
        ElMessage.error(res.err_msg || '支付失败')
      }
    })
  } catch (e: any) {
    ElMessage.error(e.response?.data?.message || '支付失败')
    payLoading.value = false
  }
}
</script>

<style scoped lang="scss">
.h5-order {
  min-height: 100vh;
  background: #f5f5f5;
  padding: 24px 16px;
}

.loading-wrap {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 60vh;
  gap: 16px;
  color: #909399;
}

.error-page {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 60vh;
  text-align: center;
  
  h2 {
    margin: 20px 0 16px;
    font-size: 18px;
    color: #303133;
  }
}

.result-card {
  background: #fff;
  border-radius: 12px;
  padding: 32px 24px;
  text-align: center;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
  
  h2 {
    margin: 16px 0 8px;
    font-size: 20px;
    color: #303133;
  }
  
  .order-no {
    font-size: 13px;
    color: #909399;
    margin-bottom: 4px;
  }
  
  .amount {
    font-size: 18px;
    font-weight: 600;
    color: #f56c6c;
    margin-bottom: 24px;
  }
  
  .pay-btn {
    width: 100%;
    height: 44px;
    margin-bottom: 16px;
  }
  
  .pay-tip {
    margin-bottom: 16px;
    padding: 16px;
    background: #fdf6ec;
    border-radius: 8px;
    color: #e6a23c;
    font-size: 14px;
    
    .order-copy {
      margin-top: 8px;
      font-size: 12px;
      color: #909399;
    }
  }
}
</style>
