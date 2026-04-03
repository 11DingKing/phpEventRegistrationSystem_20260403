<template>
  <div class="profile-page">
    <div class="page-header">
      <h1 class="page-title">个人设置</h1>
      <p class="page-desc">管理您的账号信息和密码</p>
    </div>
    
    <!-- 账号信息 -->
    <div class="info-card card">
      <div class="card-header">账号信息</div>
      <div class="card-body">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="用户名">{{ authStore.user?.username }}</el-descriptions-item>
          <el-descriptions-item label="角色">
            <el-tag :type="getRoleType(authStore.user?.role || '')">
              {{ getRoleText(authStore.user?.role || '') }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="姓名">{{ authStore.user?.real_name || '-' }}</el-descriptions-item>
          <el-descriptions-item label="邮箱">{{ authStore.user?.email || '-' }}</el-descriptions-item>
          <el-descriptions-item label="最后登录">{{ authStore.user?.last_login_at || '-' }}</el-descriptions-item>
          <el-descriptions-item label="创建时间">{{ authStore.user?.created_at || '-' }}</el-descriptions-item>
        </el-descriptions>
      </div>
    </div>
    
    <!-- 修改密码 -->
    <div class="password-card card">
      <div class="card-header">修改密码</div>
      <div class="card-body">
        <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" style="max-width: 400px">
          <el-form-item label="当前密码" prop="old_password">
            <el-input v-model="form.old_password" type="password" placeholder="请输入当前密码" show-password />
          </el-form-item>
          
          <el-form-item label="新密码" prop="new_password">
            <el-input v-model="form.new_password" type="password" placeholder="请输入新密码" show-password />
          </el-form-item>
          
          <el-form-item label="确认密码" prop="confirm_password">
            <el-input v-model="form.confirm_password" type="password" placeholder="请再次输入新密码" show-password />
          </el-form-item>
          
          <el-form-item>
            <el-button type="primary" :loading="saving" @click="handleChangePassword">修改密码</el-button>
          </el-form-item>
        </el-form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { changePassword } from '@/api/auth'
import { ElMessage, type FormInstance, type FormRules } from 'element-plus'

const authStore = useAuthStore()

const formRef = ref<FormInstance>()
const saving = ref(false)

const form = reactive({
  old_password: '',
  new_password: '',
  confirm_password: '',
})

const validateConfirmPassword = (rule: any, value: any, callback: any) => {
  if (value !== form.new_password) {
    callback(new Error('两次输入的密码不一致'))
  } else {
    callback()
  }
}

const rules: FormRules = {
  old_password: [{ required: true, message: '请输入当前密码', trigger: 'blur' }],
  new_password: [
    { required: true, message: '请输入新密码', trigger: 'blur' },
    { min: 6, message: '密码至少6个字符', trigger: 'blur' },
  ],
  confirm_password: [
    { required: true, message: '请再次输入新密码', trigger: 'blur' },
    { validator: validateConfirmPassword, trigger: 'blur' },
  ],
}

function getRoleType(role: string) {
  const map: Record<string, string> = {
    superadmin: 'danger',
    admin: 'primary',
    operator: 'success',
  }
  return map[role] || 'info'
}

function getRoleText(role: string) {
  const map: Record<string, string> = {
    superadmin: '超级管理员',
    admin: '管理员',
    operator: '运营人员',
  }
  return map[role] || role
}

async function handleChangePassword() {
  if (!formRef.value) return
  
  await formRef.value.validate(async (valid) => {
    if (!valid) return
    
    saving.value = true
    
    try {
      await changePassword({
        old_password: form.old_password,
        new_password: form.new_password,
      })
      
      ElMessage.success('密码修改成功')
      
      // 清空表单
      form.old_password = ''
      form.new_password = ''
      form.confirm_password = ''
      formRef.value?.resetFields()
    } catch (error) {
      // 错误已处理
    } finally {
      saving.value = false
    }
  })
}
</script>

<style scoped lang="scss">
.profile-page {
  max-width: 800px;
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

.info-card,
.password-card {
  margin-bottom: var(--spacing-6);
}
</style>
