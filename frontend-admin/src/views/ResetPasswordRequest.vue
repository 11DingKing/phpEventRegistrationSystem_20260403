<template>
  <div class="reset-page">
    <div class="reset-bg"></div>
    <div class="reset-container">
      <div class="reset-card">
        <h1 class="title">忘记密码</h1>
        <p class="subtitle">输入注册邮箱，我们将发送重置链接</p>
        <el-form ref="formRef" :model="form" :rules="rules" @submit.prevent="handleSubmit">
          <el-form-item prop="email">
            <el-input
              v-model="form.email"
              size="large"
              placeholder="请输入注册邮箱"
              :prefix-icon="Message"
            />
          </el-form-item>
          <el-form-item>
            <el-button
              type="primary"
              size="large"
              class="submit-btn"
              :loading="loading"
              @click="handleSubmit"
            >
              {{ loading ? '发送中...' : '发送重置链接' }}
            </el-button>
          </el-form-item>
        </el-form>
        <el-button link @click="router.push('/login')">返回登录</el-button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, type FormInstance, type FormRules } from 'element-plus'
import { Message } from '@element-plus/icons-vue'
import { resetPasswordRequest } from '@/api/auth'

const router = useRouter()
const formRef = ref<FormInstance>()
const loading = ref(false)

const form = reactive({ email: '' })

const rules: FormRules = {
  email: [
    { required: true, message: '请输入邮箱', trigger: 'blur' },
    { type: 'email', message: '请输入正确的邮箱格式', trigger: 'blur' },
  ],
}

async function handleSubmit() {
  if (!formRef.value) return
  await formRef.value.validate(async (valid) => {
    if (!valid) return
    loading.value = true
    try {
      const baseUrl = window.location.origin + (import.meta.env.BASE_URL || '/')
      await resetPasswordRequest({
        email: form.email,
        reset_base_url: baseUrl,
      })
      ElMessage.success('如果该邮箱已注册，请查收重置链接')
      router.push('/login')
    } catch (_) {
      // 拦截器已处理
    } finally {
      loading.value = false
    }
  })
}
</script>

<style scoped lang="scss">
.reset-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
}
.reset-bg {
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, #1E293B 0%, #0F172A 50%, #1E1B4B 100%);
}
.reset-container {
  position: relative;
  z-index: 1;
  width: 100%;
  max-width: 420px;
  padding: 24px;
}
.reset-card {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(20px);
  border-radius: 16px;
  padding: 40px 32px;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}
.title {
  font-size: 24px;
  font-weight: 700;
  color: #111;
  margin-bottom: 8px;
  text-align: center;
}
.subtitle {
  font-size: 14px;
  color: #64748b;
  margin-bottom: 24px;
  text-align: center;
}
.submit-btn {
  width: 100%;
  height: 48px;
}
</style>
