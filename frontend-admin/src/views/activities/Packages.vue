<template>
  <div class="packages-page">
    <div class="page-header">
      <div>
        <el-button link @click="router.back()">
          <el-icon><ArrowLeft /></el-icon>
          返回
        </el-button>
        <h1 class="page-title">套餐管理</h1>
        <p class="page-desc">{{ activity?.title }}</p>
      </div>
      <el-button type="primary" @click="showPackageDialog()">
        <el-icon><Plus /></el-icon>
        添加套餐
      </el-button>
    </div>
    
    <!-- 套餐列表 -->
    <div class="packages-list">
      <div v-for="pkg in packages" :key="pkg.id" class="package-card card">
        <div class="package-header">
          <div class="package-info">
            <h3 class="package-name">{{ pkg.name }}</h3>
            <el-tag :type="getPaymentTypeTag(pkg.payment_type)" size="small">
              {{ getPaymentTypeText(pkg.payment_type) }}
            </el-tag>
          </div>
          <div class="package-price">
            <template v-if="pkg.payment_type === 'free'">
              <span class="price-text">免费</span>
            </template>
            <template v-else-if="pkg.payment_type === 'fixed'">
              <span class="price-currency">¥</span>
              <span class="price-value">{{ pkg.fixed_amount }}</span>
            </template>
            <template v-else>
              <span class="price-text">¥{{ pkg.min_amount }} - ¥{{ pkg.max_amount }}</span>
            </template>
          </div>
        </div>
        
        <div class="package-body">
          <p class="package-desc">{{ pkg.description || '暂无描述' }}</p>
          
          <div class="package-stats">
            <div class="stat-item">
              <span class="stat-label">库存:</span>
              <span class="stat-value">{{ pkg.stock < 0 ? '不限' : pkg.stock }}</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">已售:</span>
              <span class="stat-value">{{ pkg.sold_count }}</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">表单字段:</span>
              <span class="stat-value">{{ pkg.fields?.length || 0 }} 个</span>
            </div>
          </div>
        </div>
        
        <div class="package-actions">
          <el-button type="primary" link @click="showPackageDialog(pkg)">编辑</el-button>
          <el-button type="primary" link @click="showFieldsDialog(pkg)">表单设计</el-button>
          <el-button type="danger" link @click="handleDeletePackage(pkg)">删除</el-button>
        </div>
      </div>
      
      <el-empty v-if="packages.length === 0" description="暂无套餐，请添加" />
    </div>
    
    <!-- 套餐编辑弹窗 -->
    <el-dialog
      v-model="packageDialogVisible"
      :title="editingPackage ? '编辑套餐' : '添加套餐'"
      width="600px"
    >
      <el-form ref="packageFormRef" :model="packageForm" :rules="packageRules" label-width="100px">
        <el-form-item label="套餐名称" prop="name">
          <el-input v-model="packageForm.name" placeholder="请输入套餐名称" />
        </el-form-item>
        
        <el-form-item label="套餐描述">
          <el-input v-model="packageForm.description" type="textarea" :rows="2" placeholder="套餐描述" />
        </el-form-item>
        
        <el-form-item label="支付类型" prop="payment_type">
          <el-radio-group v-model="packageForm.payment_type">
            <el-radio value="free">免费</el-radio>
            <el-radio value="fixed">固定金额</el-radio>
            <el-radio value="custom">自定义金额</el-radio>
          </el-radio-group>
        </el-form-item>
        
        <el-form-item v-if="packageForm.payment_type === 'fixed'" label="固定金额" prop="fixed_amount">
          <el-input-number v-model="packageForm.fixed_amount" :min="0" :precision="2" />
          <span style="margin-left: 8px">元</span>
        </el-form-item>
        
        <template v-if="packageForm.payment_type === 'custom'">
          <el-form-item label="最小金额" prop="min_amount">
            <el-input-number v-model="packageForm.min_amount" :min="0" :precision="2" />
            <span style="margin-left: 8px">元</span>
          </el-form-item>
          <el-form-item label="最大金额" prop="max_amount">
            <el-input-number v-model="packageForm.max_amount" :min="0" :precision="2" />
            <span style="margin-left: 8px">元 (0表示不限)</span>
          </el-form-item>
        </template>
        
        <el-form-item label="库存数量">
          <el-input-number v-model="packageForm.stock" :min="-1" />
          <span style="margin-left: 8px">-1 表示不限库存</span>
        </el-form-item>
      </el-form>
      
      <template #footer>
        <el-button @click="packageDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="handleSavePackage">保存</el-button>
      </template>
    </el-dialog>
    
    <!-- 表单字段编辑弹窗 -->
    <el-dialog
      v-model="fieldsDialogVisible"
      title="表单设计"
      width="800px"
      top="5vh"
    >
      <div class="fields-editor">
        <div class="fields-toolbar">
          <el-button type="primary" size="small" @click="addField">
            <el-icon><Plus /></el-icon>
            添加字段
          </el-button>
        </div>
        
        <div class="fields-list">
          <div v-for="(field, index) in editingFields" :key="index" class="field-item">
            <div class="field-header">
              <el-icon class="drag-handle"><Rank /></el-icon>
              <span class="field-index">字段 {{ index + 1 }}</span>
              <el-button type="danger" link size="small" @click="removeField(index)">
                <el-icon><Delete /></el-icon>
              </el-button>
            </div>
            
            <el-row :gutter="12">
              <el-col :span="8">
                <el-form-item label="字段名">
                  <el-input v-model="field.field_name" placeholder="如: name" size="small" />
                </el-form-item>
              </el-col>
              <el-col :span="8">
                <el-form-item label="显示标签">
                  <el-input v-model="field.field_label" placeholder="如: 姓名" size="small" />
                </el-form-item>
              </el-col>
              <el-col :span="8">
                <el-form-item label="字段类型">
                  <el-select v-model="field.field_type" size="small" style="width: 100%">
                    <el-option label="单行文本" value="text" />
                    <el-option label="多行文本" value="textarea" />
                    <el-option label="数字" value="number" />
                    <el-option label="邮箱" value="email" />
                    <el-option label="手机号" value="phone" />
                    <el-option label="下拉选择" value="select" />
                    <el-option label="单选框" value="radio" />
                    <el-option label="复选框" value="checkbox" />
                    <el-option label="日期" value="date" />
                    <el-option label="文件上传" value="file" />
                    <el-option label="地理位置" value="location" />
                  </el-select>
                </el-form-item>
              </el-col>
            </el-row>
            
            <el-row :gutter="12">
              <el-col :span="12">
                <el-form-item label="占位文字">
                  <el-input v-model="field.placeholder" placeholder="输入提示" size="small" />
                </el-form-item>
              </el-col>
              <el-col :span="12">
                <el-form-item label="是否必填">
                  <el-switch v-model="field.is_required" :active-value="1" :inactive-value="0" />
                </el-form-item>
              </el-col>
            </el-row>
            
            <el-form-item v-if="['select', 'radio', 'checkbox'].includes(field.field_type)" label="选项">
              <el-input
                v-model="field.optionsText"
                placeholder="多个选项用逗号分隔，如: 选项1,选项2,选项3"
                size="small"
              />
            </el-form-item>
            
            <!-- 校验规则配置 -->
            <div class="validation-rules">
              <el-row :gutter="12">
                <el-col v-if="['text', 'textarea', 'phone', 'email'].includes(field.field_type)" :span="6">
                  <el-form-item label="最小长度">
                    <el-input-number v-model="field.validationRules.minLength" :min="0" size="small" style="width: 100%" controls-position="right" />
                  </el-form-item>
                </el-col>
                <el-col v-if="['text', 'textarea', 'phone', 'email'].includes(field.field_type)" :span="6">
                  <el-form-item label="最大长度">
                    <el-input-number v-model="field.validationRules.maxLength" :min="0" size="small" style="width: 100%" controls-position="right" />
                  </el-form-item>
                </el-col>
                <el-col v-if="field.field_type === 'number'" :span="6">
                  <el-form-item label="最小值">
                    <el-input-number v-model="field.validationRules.min" size="small" style="width: 100%" controls-position="right" />
                  </el-form-item>
                </el-col>
                <el-col v-if="field.field_type === 'number'" :span="6">
                  <el-form-item label="最大值">
                    <el-input-number v-model="field.validationRules.max" size="small" style="width: 100%" controls-position="right" />
                  </el-form-item>
                </el-col>
                <el-col v-if="['text', 'phone', 'email'].includes(field.field_type)" :span="12">
                  <el-form-item label="正则校验">
                    <el-input v-model="field.validationRules.pattern" placeholder="如: /^\d{6}$/" size="small" />
                  </el-form-item>
                </el-col>
                <el-col v-if="field.field_type === 'file'" :span="12">
                  <el-form-item label="允许文件类型">
                    <el-input v-model="field.validationRules.allowedTypes" placeholder="如: jpg,png,pdf" size="small" />
                  </el-form-item>
                </el-col>
              </el-row>
            </div>
          </div>
          
          <el-empty v-if="editingFields.length === 0" description="暂无字段，请添加" />
        </div>
      </div>
      
      <template #footer>
        <el-button @click="fieldsDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="savingFields" @click="handleSaveFields">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ElMessage, ElMessageBox, type FormInstance, type FormRules } from 'element-plus'
import {
  getActivity,
  getPackages,
  createPackage,
  updatePackage,
  deletePackage,
  saveFormFields,
  type Activity,
  type Package,
  type FormField,
} from '@/api/activity'

const router = useRouter()
const route = useRoute()

const activityId = Number(route.params.id)

const activity = ref<Activity | null>(null)
const packages = ref<Package[]>([])

// 套餐编辑
const packageDialogVisible = ref(false)
const packageFormRef = ref<FormInstance>()
const editingPackage = ref<Package | null>(null)
const saving = ref(false)

const packageForm = reactive({
  name: '',
  description: '',
  payment_type: 'fixed' as 'free' | 'fixed' | 'custom',
  fixed_amount: 0,
  min_amount: 0,
  max_amount: 0,
  stock: -1,
})

const packageRules: FormRules = {
  name: [{ required: true, message: '请输入套餐名称', trigger: 'blur' }],
  payment_type: [{ required: true, message: '请选择支付类型', trigger: 'change' }],
}

// 表单字段编辑
const fieldsDialogVisible = ref(false)
const editingPackageId = ref<number | null>(null)
const editingFields = ref<(FormField & { optionsText?: string; validationRules?: Record<string, any> })[]>([])
const savingFields = ref(false)

onMounted(async () => {
  await fetchActivity()
  await fetchPackages()
})

async function fetchActivity() {
  try {
    const res = await getActivity(activityId)
    activity.value = res.data
  } catch (error) {
    ElMessage.error('获取活动信息失败')
    router.back()
  }
}

async function fetchPackages() {
  try {
    const res = await getPackages(activityId)
    packages.value = res.data
  } catch (error) {
    console.error('获取套餐列表失败', error)
  }
}

function getPaymentTypeTag(type: string) {
  const map: Record<string, string> = {
    free: 'success',
    fixed: 'primary',
    custom: 'warning',
  }
  return map[type] || 'info'
}

function getPaymentTypeText(type: string) {
  const map: Record<string, string> = {
    free: '免费',
    fixed: '固定金额',
    custom: '自定义金额',
  }
  return map[type] || type
}

function showPackageDialog(pkg?: Package) {
  editingPackage.value = pkg || null
  
  if (pkg) {
    Object.assign(packageForm, {
      name: pkg.name,
      description: pkg.description,
      payment_type: pkg.payment_type,
      fixed_amount: pkg.fixed_amount,
      min_amount: pkg.min_amount,
      max_amount: pkg.max_amount,
      stock: pkg.stock,
    })
  } else {
    Object.assign(packageForm, {
      name: '',
      description: '',
      payment_type: 'fixed',
      fixed_amount: 0,
      min_amount: 0,
      max_amount: 0,
      stock: -1,
    })
  }
  
  packageDialogVisible.value = true
}

async function handleSavePackage() {
  if (!packageFormRef.value) return
  
  await packageFormRef.value.validate(async (valid) => {
    if (!valid) return
    
    saving.value = true
    
    try {
      if (editingPackage.value) {
        await updatePackage(editingPackage.value.id, packageForm)
        ElMessage.success('保存成功')
      } else {
        await createPackage(activityId, packageForm)
        ElMessage.success('创建成功')
      }
      packageDialogVisible.value = false
      await fetchPackages()
    } catch (error) {
      // 错误已处理
    } finally {
      saving.value = false
    }
  })
}

async function handleDeletePackage(pkg: Package) {
  try {
    await ElMessageBox.confirm(`确定要删除套餐"${pkg.name}"吗？`, '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning',
    })
    await deletePackage(pkg.id)
    ElMessage.success('删除成功')
    fetchPackages()
  } catch (error) {
    // 用户取消
  }
}

function showFieldsDialog(pkg: Package) {
  editingPackageId.value = pkg.id
  editingFields.value = (pkg.fields || []).map(f => {
    let opts: string[] = []
    if (Array.isArray(f.field_options)) {
      opts = f.field_options
    } else if (typeof f.field_options === 'string') {
      try {
        const parsed = JSON.parse(f.field_options)
        opts = Array.isArray(parsed) ? parsed : []
      } catch (_) {}
    }
    return {
      ...f,
      optionsText: opts.join(','),
      validationRules: (f.validation_rules && typeof f.validation_rules === 'object')
        ? { ...f.validation_rules }
        : {},
    }
  })
  fieldsDialogVisible.value = true
}

function addField() {
  editingFields.value.push({
    field_name: '',
    field_label: '',
    field_type: 'text',
    placeholder: '',
    is_required: 0,
    optionsText: '',
    validationRules: {},
  })
}

function removeField(index: number) {
  editingFields.value.splice(index, 1)
}

async function handleSaveFields() {
  if (!editingPackageId.value) return
  
  // 验证
  for (const field of editingFields.value) {
    if (!field.field_name || !field.field_label) {
      ElMessage.error('请填写完整的字段信息')
      return
    }
  }
  
  savingFields.value = true
  
  try {
    const fields = editingFields.value.map(f => {
      const rules: Record<string, any> = {}
      if (f.validationRules) {
        for (const [k, v] of Object.entries(f.validationRules)) {
          if (v !== undefined && v !== null && v !== '') rules[k] = v
        }
      }
      return {
        ...f,
        field_options: f.optionsText ? f.optionsText.split(',').map(s => s.trim()).filter(Boolean) : null,
        validation_rules: Object.keys(rules).length ? rules : null,
      }
    })
    
    await saveFormFields(editingPackageId.value, fields)
    ElMessage.success('保存成功')
    fieldsDialogVisible.value = false
    fetchPackages()
  } catch (error) {
    // 错误已处理
  } finally {
    savingFields.value = false
  }
}
</script>

<style scoped lang="scss">
.packages-page {
  max-width: 900px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: var(--spacing-6);
  
  .page-title {
    font-size: var(--text-xl);
    font-weight: var(--font-bold);
    color: var(--color-gray-900);
    margin: var(--spacing-2) 0 var(--spacing-1);
  }
  
  .page-desc {
    color: var(--color-gray-500);
  }
}

.packages-list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-4);
}

.package-card {
  padding: var(--spacing-5);
  
  .package-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-4);
    
    .package-info {
      display: flex;
      align-items: center;
      gap: var(--spacing-3);
      
      .package-name {
        font-size: var(--text-lg);
        font-weight: var(--font-semibold);
      }
    }
    
    .package-price {
      .price-currency {
        font-size: var(--text-sm);
        color: var(--color-error);
      }
      
      .price-value {
        font-size: var(--text-2xl);
        font-weight: var(--font-bold);
        color: var(--color-error);
      }
      
      .price-text {
        font-size: var(--text-base);
        font-weight: var(--font-semibold);
        color: var(--color-gray-700);
      }
    }
  }
  
  .package-body {
    .package-desc {
      color: var(--color-gray-500);
      margin-bottom: var(--spacing-3);
    }
    
    .package-stats {
      display: flex;
      gap: var(--spacing-6);
      
      .stat-item {
        .stat-label {
          color: var(--color-gray-500);
          margin-right: var(--spacing-1);
        }
        
        .stat-value {
          font-weight: var(--font-medium);
        }
      }
    }
  }
  
  .package-actions {
    margin-top: var(--spacing-4);
    padding-top: var(--spacing-4);
    border-top: 1px solid var(--color-gray-100);
    display: flex;
    gap: var(--spacing-4);
  }
}

.fields-editor {
  .fields-toolbar {
    margin-bottom: var(--spacing-4);
  }
  
  .fields-list {
    max-height: 60vh;
    overflow-y: auto;
  }
  
  .field-item {
    background: var(--color-gray-50);
    border-radius: var(--radius-md);
    padding: var(--spacing-4);
    margin-bottom: var(--spacing-3);
    
    .field-header {
      display: flex;
      align-items: center;
      gap: var(--spacing-2);
      margin-bottom: var(--spacing-3);
      
      .drag-handle {
        cursor: move;
        color: var(--color-gray-400);
      }
      
      .field-index {
        flex: 1;
        font-weight: var(--font-medium);
        color: var(--color-gray-600);
      }
    }
    
    :deep(.el-form-item) {
      margin-bottom: var(--spacing-2);
      
      .el-form-item__label {
        font-size: var(--text-xs);
      }
    }
    
    .validation-rules {
      background: var(--color-gray-100);
      border-radius: var(--radius-sm);
      padding: var(--spacing-2) var(--spacing-3);
      margin-top: var(--spacing-1);
    }
  }
}
</style>
