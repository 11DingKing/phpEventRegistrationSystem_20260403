<template>
  <div class="wechat-config">
    <div class="page-header">
      <h1 class="page-title">微信支付配置</h1>
      <p class="page-desc">配置微信支付相关参数</p>
    </div>
    
    <div class="config-form card">
      <div class="card-body">
        <el-form ref="formRef" :model="form" label-width="120px" style="max-width: 600px">
          <el-form-item label="AppID" prop="app_id">
            <el-input v-model="form.app_id" placeholder="微信公众号AppID" />
          </el-form-item>
          
          <el-form-item label="AppSecret" prop="app_secret">
            <el-input
              v-model="form.app_secret"
              type="password"
              :placeholder="config?.app_secret_masked || '微信公众号AppSecret'"
              show-password
            />
            <div class="form-tip">留空表示不修改</div>
          </el-form-item>
          
          <el-form-item label="商户号" prop="mch_id">
            <el-input v-model="form.mch_id" placeholder="微信支付商户号" />
          </el-form-item>
          
          <el-form-item label="API密钥" prop="api_key">
            <el-input
              v-model="form.api_key"
              type="password"
              :placeholder="config?.api_key_masked || 'API密钥'"
              show-password
            />
            <div class="form-tip">留空表示不修改</div>
          </el-form-item>
          
          <el-form-item label="API v3密钥" prop="api_v3_key">
            <el-input
              v-model="form.api_v3_key"
              type="password"
              :placeholder="config?.api_v3_key_masked || 'API v3密钥（可选）'"
              show-password
            />
          </el-form-item>
          
          <el-form-item label="支付回调地址" prop="notify_url">
            <el-input v-model="form.notify_url" placeholder="https://yourdomain.com/api/wechat/notify" />
          </el-form-item>
          
          <el-form-item label="启用状态">
            <el-switch v-model="form.status" :active-value="1" :inactive-value="0" />
          </el-form-item>
          
          <el-form-item>
            <el-button type="primary" :loading="saving" @click="handleSave">保存配置</el-button>
            <el-button :loading="testing" @click="handleTest">测试连接</el-button>
          </el-form-item>
        </el-form>
      </div>
    </div>
    
    <!-- 证书上传 -->
    <div class="cert-upload card">
      <div class="card-header">支付证书</div>
      <div class="card-body">
        <el-alert type="info" :closable="false" style="margin-bottom: 16px">
          微信支付退款等操作需要上传支付证书，请从微信商户平台下载证书文件
        </el-alert>
        
        <el-form label-width="120px" style="max-width: 600px">
          <el-form-item label="证书文件">
            <el-upload
              ref="certUploadRef"
              :auto-upload="false"
              :limit="1"
              accept=".pem"
              @change="(file: any) => certFile = file.raw"
            >
              <el-button>选择 apiclient_cert.pem</el-button>
            </el-upload>
          </el-form-item>
          
          <el-form-item label="密钥文件">
            <el-upload
              ref="keyUploadRef"
              :auto-upload="false"
              :limit="1"
              accept=".pem"
              @change="(file: any) => keyFile = file.raw"
            >
              <el-button>选择 apiclient_key.pem</el-button>
            </el-upload>
          </el-form-item>
          
          <el-form-item>
            <el-button type="primary" :loading="uploading" @click="handleUploadCert">上传证书</el-button>
          </el-form-item>
        </el-form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, type FormInstance } from 'element-plus'
import { getWechatConfig, updateWechatConfig, testWechatConfig, uploadWechatCert, type WechatConfig } from '@/api/wechat'

const formRef = ref<FormInstance>()
const config = ref<WechatConfig | null>(null)

const form = reactive({
  app_id: '',
  app_secret: '',
  mch_id: '',
  api_key: '',
  api_v3_key: '',
  notify_url: '',
  status: 0,
})

const saving = ref(false)
const testing = ref(false)
const uploading = ref(false)
const certFile = ref<File | null>(null)
const keyFile = ref<File | null>(null)

onMounted(async () => {
  await fetchConfig()
})

async function fetchConfig() {
  try {
    const res = await getWechatConfig()
    config.value = res.data
    if (res.data) {
      form.app_id = res.data.app_id || ''
      form.mch_id = res.data.mch_id || ''
      form.notify_url = res.data.notify_url || ''
      form.status = res.data.status || 0
    }
  } catch (error) {
    console.error('获取配置失败', error)
  }
}

async function handleSave() {
  saving.value = true
  try {
    await updateWechatConfig(form)
    ElMessage.success('保存成功')
    fetchConfig()
  } catch (error) {
    // 错误已处理
  } finally {
    saving.value = false
  }
}

async function handleTest() {
  testing.value = true
  try {
    await testWechatConfig()
    ElMessage.success('连接测试成功')
  } catch (error) {
    // 错误已处理
  } finally {
    testing.value = false
  }
}

async function handleUploadCert() {
  if (!certFile.value || !keyFile.value) {
    ElMessage.warning('请选择证书文件和密钥文件')
    return
  }
  
  uploading.value = true
  try {
    const formData = new FormData()
    formData.append('cert', certFile.value)
    formData.append('key', keyFile.value)
    
    await uploadWechatCert(formData)
    ElMessage.success('证书上传成功')
    certFile.value = null
    keyFile.value = null
  } catch (error) {
    // 错误已处理
  } finally {
    uploading.value = false
  }
}
</script>

<style scoped lang="scss">
.wechat-config {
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

.config-form,
.cert-upload {
  margin-bottom: var(--spacing-6);
}

.form-tip {
  font-size: var(--text-xs);
  color: var(--color-gray-500);
  margin-top: var(--spacing-1);
}
</style>
