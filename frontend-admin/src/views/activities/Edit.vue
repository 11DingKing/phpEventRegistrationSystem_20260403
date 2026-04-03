<template>
  <div class="activity-edit">
    <div class="page-header">
      <div>
        <el-button link @click="router.back()">
          <el-icon><ArrowLeft /></el-icon>
          返回
        </el-button>
        <h1 class="page-title">{{ isEdit ? '编辑活动' : '创建活动' }}</h1>
      </div>
      <div class="header-actions">
        <el-button @click="router.back()">取消</el-button>
        <el-button type="primary" :loading="saving" @click="handleSave">
          {{ saving ? '保存中...' : '保存' }}
        </el-button>
      </div>
    </div>
    
    <div class="edit-content">
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="100px"
        label-position="top"
      >
        <!-- 基本信息 -->
        <div class="form-section card">
          <div class="section-title">基本信息</div>
          <div class="section-body">
            <el-form-item label="活动标题" prop="title">
              <el-input v-model="form.title" placeholder="请输入活动标题" maxlength="200" show-word-limit />
            </el-form-item>
            
            <el-form-item label="活动链接" prop="slug">
              <el-input v-model="form.slug" placeholder="留空自动生成">
                <template #prepend>/h5/</template>
              </el-input>
            </el-form-item>
            
            <el-form-item label="活动简介" prop="description">
              <el-input v-model="form.description" type="textarea" :rows="3" placeholder="简要描述活动" />
            </el-form-item>
            
            <el-row :gutter="24">
              <el-col :span="12">
                <el-form-item label="开始时间">
                  <el-date-picker
                    v-model="form.start_time"
                    type="datetime"
                    placeholder="选择开始时间"
                    style="width: 100%"
                  />
                </el-form-item>
              </el-col>
              <el-col :span="12">
                <el-form-item label="结束时间">
                  <el-date-picker
                    v-model="form.end_time"
                    type="datetime"
                    placeholder="选择结束时间"
                    style="width: 100%"
                  />
                </el-form-item>
              </el-col>
            </el-row>
          </div>
        </div>
        
        <!-- 封面图片 -->
        <div class="form-section card">
          <div class="section-title">封面图片</div>
          <div class="section-body">
            <el-form-item label="封面图" prop="cover_image">
              <div class="cover-upload">
                <el-upload
                  class="cover-uploader"
                  :show-file-list="false"
                  :before-upload="beforeCoverUpload"
                  :http-request="handleCoverUpload"
                >
                  <img v-if="form.cover_image" :src="form.cover_image" class="cover-preview" />
                  <div v-else class="cover-placeholder">
                    <el-icon :size="40"><Plus /></el-icon>
                    <span>上传封面</span>
                  </div>
                </el-upload>
                <div class="upload-tip">建议尺寸: 750 x 400 像素，支持 JPG/PNG</div>
              </div>
            </el-form-item>
          </div>
        </div>
        
        <!-- 活动详情 -->
        <div class="form-section card">
          <div class="section-title">活动详情</div>
          <div class="section-body">
            <el-form-item prop="content">
              <div class="editor-container">
                <Toolbar
                  class="editor-toolbar"
                  :editor="editorRef"
                  :defaultConfig="toolbarConfig"
                  mode="default"
                />
                <Editor
                  class="editor-content"
                  v-model="form.content"
                  :defaultConfig="editorConfig"
                  mode="default"
                  @onCreated="handleEditorCreated"
                />
              </div>
            </el-form-item>
          </div>
        </div>
        
        <!-- 分享设置 -->
        <div class="form-section card">
          <div class="section-title">微信分享设置</div>
          <div class="section-body">
            <el-form-item label="分享标题">
              <el-input v-model="form.share_title" placeholder="默认使用活动标题" maxlength="32" show-word-limit />
            </el-form-item>
            
            <el-form-item label="分享描述">
              <el-input v-model="form.share_desc" type="textarea" :rows="2" placeholder="分享时显示的描述文字" maxlength="64" show-word-limit />
            </el-form-item>
            
            <el-form-item label="分享图片">
              <el-input v-model="form.share_image" placeholder="分享时显示的缩略图URL，默认使用封面图" />
            </el-form-item>
          </div>
        </div>
      </el-form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, shallowRef, onMounted, onBeforeUnmount } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ElMessage, type FormInstance, type FormRules, type UploadRawFile } from 'element-plus'
import { getActivity, createActivity, updateActivity } from '@/api/activity'
import { uploadImage } from '@/api/upload'
import '@wangeditor/editor/dist/css/style.css'
import { Editor, Toolbar } from '@wangeditor/editor-for-vue'
import type { IDomEditor, IEditorConfig, IToolbarConfig } from '@wangeditor/editor'

const router = useRouter()
const route = useRoute()

const activityId = route.params.id as string
const isEdit = !!activityId

const formRef = ref<FormInstance>()
const editorRef = shallowRef<IDomEditor>()
const saving = ref(false)

const form = reactive({
  title: '',
  slug: '',
  description: '',
  content: '',
  cover_image: '',
  share_title: '',
  share_desc: '',
  share_image: '',
  start_time: '',
  end_time: '',
})

const rules: FormRules = {
  title: [
    { required: true, message: '请输入活动标题', trigger: 'blur' },
    { max: 200, message: '活动标题不能超过200个字符', trigger: 'blur' },
  ],
  slug: [
    { max: 100, message: '活动链接不能超过100个字符', trigger: 'blur' },
    { pattern: /^[a-zA-Z0-9_-]*$/, message: '活动链接只能包含字母、数字、下划线和连字符', trigger: 'blur' },
  ],
  description: [
    { max: 500, message: '活动简介不能超过500个字符', trigger: 'blur' },
  ],
}

// 工具栏配置
const toolbarConfig: Partial<IToolbarConfig> = {}

// 编辑器配置
const editorConfig: Partial<IEditorConfig> = {
  placeholder: '请输入活动详情内容...',
  MENU_CONF: {
    uploadImage: {
      server: '/api/upload/image',
      fieldName: 'file',
      headers: {
        Authorization: `Bearer ${localStorage.getItem('token')}`,
      },
      customInsert(res: any, insertFn: Function) {
        if (res.code === 200) {
          insertFn(res.data.url, res.data.name, res.data.url)
        } else {
          ElMessage.error(res.message || '上传失败')
        }
      },
    },
  },
}

function handleEditorCreated(editor: IDomEditor) {
  editorRef.value = editor
}

onMounted(async () => {
  if (isEdit) {
    await fetchActivity()
  }
})

onBeforeUnmount(() => {
  const editor = editorRef.value
  if (editor) {
    editor.destroy()
  }
})

async function fetchActivity() {
  try {
    const res = await getActivity(Number(activityId))
    Object.assign(form, res.data)
  } catch (error) {
    ElMessage.error('获取活动信息失败')
    router.back()
  }
}

function beforeCoverUpload(file: UploadRawFile) {
  const isImage = file.type.startsWith('image/')
  const isLt5M = file.size / 1024 / 1024 < 5
  
  if (!isImage) {
    ElMessage.error('只能上传图片文件')
    return false
  }
  if (!isLt5M) {
    ElMessage.error('图片大小不能超过 5MB')
    return false
  }
  return true
}

async function handleCoverUpload({ file }: { file: File }) {
  try {
    const res = await uploadImage(file)
    const url = res.data?.url || ''
    const base = import.meta.env.VITE_API_BASE_URL ? new URL(import.meta.env.VITE_API_BASE_URL).origin : window.location.origin
    form.cover_image = url.startsWith('http') ? url : base + (url.startsWith('/') ? url : '/' + url)
    ElMessage.success('上传成功')
  } catch (error) {
    ElMessage.error('上传失败')
  }
}

async function handleSave() {
  if (!formRef.value) return
  
  try {
    const valid = await formRef.value.validate()
    if (!valid) return
  } catch {
    // 表单验证失败
    return
  }
  
  saving.value = true
  
  try {
    const data = { ...form }
    
    if (isEdit) {
      await updateActivity(Number(activityId), data)
      ElMessage.success('保存成功')
    } else {
      await createActivity(data)
      ElMessage.success('创建成功')
      router.push('/activities')
    }
  } catch (error) {
    // 错误已在拦截器处理，这里不需要再提示
    console.error('保存失败:', error)
  } finally {
    saving.value = false
  }
}
</script>

<style scoped lang="scss">
.activity-edit {
  max-width: 900px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: var(--spacing-6);
  
  .page-title {
    font-size: var(--text-xl);
    font-weight: var(--font-bold);
    color: var(--color-gray-900);
    margin-top: var(--spacing-2);
  }
  
  .header-actions {
    display: flex;
    gap: var(--spacing-3);
  }
}

.form-section {
  margin-bottom: var(--spacing-6);
  
  .section-title {
    padding: var(--spacing-4) var(--spacing-6);
    font-weight: var(--font-semibold);
    font-size: var(--text-base);
    border-bottom: 1px solid var(--color-gray-200);
  }
  
  .section-body {
    padding: var(--spacing-6);
  }
}

.cover-upload {
  .cover-uploader {
    :deep(.el-upload) {
      width: 300px;
      height: 180px;
      border: 2px dashed var(--color-gray-300);
      border-radius: var(--radius-lg);
      overflow: hidden;
      transition: border-color var(--duration-fast);
      
      &:hover {
        border-color: var(--color-primary);
      }
    }
    
    .cover-preview {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .cover-placeholder {
      width: 100%;
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: var(--spacing-2);
      color: var(--color-gray-400);
    }
  }
  
  .upload-tip {
    margin-top: var(--spacing-2);
    font-size: var(--text-xs);
    color: var(--color-gray-500);
  }
}

.editor-container {
  border: 1px solid var(--color-gray-200);
  border-radius: var(--radius-md);
  overflow: hidden;
  
  .editor-toolbar {
    border-bottom: 1px solid var(--color-gray-200);
  }
  
  .editor-content {
    min-height: 400px;
    overflow-y: hidden;
  }
}
</style>
