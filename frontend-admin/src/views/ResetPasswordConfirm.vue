<template>
  <div class="reset-page">
    <div class="reset-bg"></div>
    <div class="reset-container">
      <div class="reset-card">
        <h1 class="title">设置新密码</h1>
        <p class="subtitle">请输入新密码（至少 6 位）</p>
        <el-form ref="formRef" :model="form" :rules="rules" @submit.prevent="handleSubmit">
          <el-form-item prop="password">
            <el-input
              v-model="form.password"
              type="password"
              size="large"
              placeholder="请输入新密码"
              :prefix-icon="Lock"
              show-password
            />
          </el-form-item>
          <el-form-item prop="password_confirm">
            <el-input
              v-model="form.password_confirm"
              type="password"
              size="large"
              placeholder="再次输入新密码"
              :prefix-icon="Lock"
              show-password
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
              {{ loading ? '提交中...' : '确认重置' }}
            </el-button>
          </el-form-item>
        </el-form>
        <el-button link @click="router.push('/login')">返回登录</el-button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ElMessage, type FormInstance, type FormRules } from 'element-plus'
import { Lock } from '@element-plus/icons-vue'
import { resetPasswordConfirm } from '@/api/auth'

const router = useRouter()
const route = useRoute()
const formRef = ref<FormInstance>()
const loading = ref(false)
const token = ref('')

const form = reactive({ password: '', password_confirm: '' })

const validateConfirm = (_: any, value: string, cb: (e?: Error) => void) => {
  if (value !== form.password) {
    cb(new Error('两次输入密码不一致'))
  } else {
    cb()
  }
}

const rules: FormRules = {
  password: [
    { required: true, message: '请输入新密码', trigger: 'blur' },
    { min: 6, message: '密码至少 6 位', trigger: 'blur' },
  ],
  password_confirm: [
    { required: true, message: '请再次输入密码', trigger: 'blur' },
    { validator: validateConfirm, trigger: 'blur' },
  ],
}

onMounted(() => {
  token.value = (route.query.token as string) || ''
  if (!token.value) {
    ElMessage.error('无效的重置链接')
    router.replace('/login')
  }
})

async function handleSubmit() {
  if (!formRef.value || !token.value) return
  await formRef.value.validate(async (valid) => {
    if (!valid) return
    loading.value = true
    try {
      await resetPasswordConfirm({ token: token.value, password: form.password })
      ElMessage.success('密码重置成功，请登录')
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
