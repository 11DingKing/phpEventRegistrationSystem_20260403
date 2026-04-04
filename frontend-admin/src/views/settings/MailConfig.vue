<template>
  <div class="mail-config">
    <div class="page-header">
      <h1 class="page-title">邮件配置</h1>
      <p class="page-desc">配置邮件发送参数，用于发送报名状态变更通知</p>
    </div>
    
    <div class="config-form card">
      <div class="card-body">
        <el-form ref="formRef" :model="form" label-width="140px" style="max-width: 600px">
          <el-form-item label="发送模式" prop="mail_driver">
            <el-select v-model="form.mail_driver" style="width: 100%">
              <el-option label="日志模式（开发环境）" value="log" />
              <el-option label="SMTP 模式（生产环境）" value="smtp" />
              <el-option label="PHP mail() 函数" value="mail" />
            </el-select>
            <div class="form-tip">
              <template v-if="form.mail_driver === 'log'">
                日志模式：邮件内容会写入 storage/logs/mail_*.log 文件，不会真实发送
              </template>
              <template v-else-if="form.mail_driver === 'smtp'">
                SMTP 模式：需要配置 SMTP 服务器信息
              </template>
              <template v-else>
                PHP mail() 函数：依赖服务器邮件配置
              </template>
            </div>
          </el-form-item>
          
          <template v-if="form.mail_driver === 'smtp'">
            <el-form-item label="SMTP 服务器" prop="smtp_host">
              <el-input v-model="form.smtp_host" placeholder="例如: smtp.example.com" />
            </el-form-item>
            
            <el-form-item label="SMTP 端口" prop="smtp_port">
              <el-input-number v-model="form.smtp_port" :min="1" :max="65535" style="width: 100%" />
              <div class="form-tip">常用端口：25（无加密）、465（SSL）、587（TLS）</div>
            </el-form-item>
            
            <el-form-item label="加密方式" prop="smtp_encryption">
              <el-select v-model="form.smtp_encryption" style="width: 100%" clearable placeholder="请选择加密方式">
                <el-option label="无加密" value="" />
                <el-option label="SSL" value="ssl" />
                <el-option label="TLS" value="tls" />
              </el-select>
            </el-form-item>
            
            <el-form-item label="SMTP 用户名" prop="smtp_username">
              <el-input
                v-model="form.smtp_username"
                type="password"
                :placeholder="config?.smtp_username_masked || 'SMTP 用户名（通常是邮箱地址）'"
                show-password
              />
              <div class="form-tip">留空表示不修改</div>
            </el-form-item>
            
            <el-form-item label="SMTP 密码" prop="smtp_password">
              <el-input
                v-model="form.smtp_password"
                type="password"
                :placeholder="config?.smtp_password_masked || 'SMTP 密码或授权码'"
                show-password
              />
              <div class="form-tip">留空表示不修改。部分邮箱需要使用授权码而非登录密码</div>
            </el-form-item>
          </template>
          
          <el-form-item label="发件人邮箱" prop="mail_from_address">
            <el-input v-model="form.mail_from_address" placeholder="noreply@example.com" />
          </el-form-item>
          
          <el-form-item label="发件人名称" prop="mail_from_name">
            <el-input v-model="form.mail_from_name" placeholder="活动报名系统" />
          </el-form-item>
          
          <el-form-item label="启用状态">
            <el-switch v-model="form.status" :active-value="1" :inactive-value="0" />
          </el-form-item>
          
          <el-form-item>
            <el-button type="primary" :loading="saving" @click="handleSave">保存配置</el-button>
            <el-button :loading="testing" @click="showTestDialog">测试发送</el-button>
          </el-form-item>
        </el-form>
      </div>
    </div>
    
    <!-- 测试邮件对话框 -->
    <el-dialog v-model="showTest" title="测试邮件发送" width="400px">
      <el-form label-width="100px">
        <el-form-item label="测试邮箱" required>
          <el-input v-model="testEmail" placeholder="请输入测试邮箱地址" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showTest = false">取消</el-button>
        <el-button type="primary" :loading="testing" @click="handleTest">发送测试邮件</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, type FormInstance } from 'element-plus'
import { getMailConfig, updateMailConfig, testMailConfig, type MailConfig } from '@/api/mail'

const formRef = ref<FormInstance>()
const config = ref<MailConfig | null>(null)
const showTest = ref(false)
const testEmail = ref('')

const form = reactive({
  mail_driver: 'log',
  smtp_host: '',
  smtp_port: 25,
  smtp_username: '',
  smtp_password: '',
  smtp_encryption: '',
  mail_from_address: '',
  mail_from_name: '',
  status: 0,
})

const saving = ref(false)
const testing = ref(false)

onMounted(async () => {
  await fetchConfig()
})

async function fetchConfig() {
  try {
    const res = await getMailConfig()
    config.value = res.data
    if (res.data) {
      form.mail_driver = res.data.mail_driver || 'log'
      form.smtp_host = res.data.smtp_host || ''
      form.smtp_port = res.data.smtp_port || 25
      form.smtp_encryption = res.data.smtp_encryption || ''
      form.mail_from_address = res.data.mail_from_address || ''
      form.mail_from_name = res.data.mail_from_name || ''
      form.status = res.data.status || 0
    }
  } catch (error) {
    console.error('获取配置失败', error)
  }
}

async function handleSave() {
  saving.value = true
  try {
    const data: Record<string, any> = {
      mail_driver: form.mail_driver,
      mail_from_address: form.mail_from_address,
      mail_from_name: form.mail_from_name,
      status: form.status,
    }
    
    if (form.mail_driver === 'smtp') {
      data.smtp_host = form.smtp_host
      data.smtp_port = form.smtp_port
      data.smtp_encryption = form.smtp_encryption
      if (form.smtp_username) {
        data.smtp_username = form.smtp_username
      }
      if (form.smtp_password) {
        data.smtp_password = form.smtp_password
      }
    }
    
    await updateMailConfig(data)
    ElMessage.success('保存成功')
    fetchConfig()
  } catch (error) {
    // 错误已处理
  } finally {
    saving.value = false
  }
}

function showTestDialog() {
  testEmail.value = ''
  showTest.value = true
}

async function handleTest() {
  if (!testEmail.value) {
    ElMessage.warning('请输入测试邮箱地址')
    return
  }
  
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(testEmail.value)) {
    ElMessage.warning('请输入有效的邮箱地址')
    return
  }
  
  testing.value = true
  try {
    const res = await testMailConfig({ test_email: testEmail.value })
    ElMessage.success(res.data?.message || '测试成功')
    showTest.value = false
  } catch (error) {
    // 错误已处理
  } finally {
    testing.value = false
  }
}
</script>

<style scoped lang="scss">
.mail-config {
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

.config-form {
  margin-bottom: var(--spacing-6);
}

.form-tip {
  font-size: var(--text-xs);
  color: var(--color-gray-500);
  margin-top: var(--spacing-1);
}
</style>
