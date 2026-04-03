<template>
  <div class="admins-page">
    <div class="page-header">
      <div>
        <h1 class="page-title">管理员管理</h1>
        <p class="page-desc">管理系统管理员账号</p>
      </div>
      <el-button type="primary" @click="showDialog()">
        <el-icon><Plus /></el-icon>
        添加管理员
      </el-button>
    </div>
    
    <div class="table-card card">
      <el-table :data="list" v-loading="loading" stripe>
        <el-table-column prop="username" label="用户名" width="150" />
        <el-table-column prop="real_name" label="姓名" width="120" />
        <el-table-column prop="email" label="邮箱" min-width="180" />
        <el-table-column prop="role" label="角色" width="120">
          <template #default="{ row }">
            <el-tag :type="getRoleType(row.role)" size="small">
              {{ getRoleText(row.role) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="row.status === 1 ? 'success' : 'danger'" size="small">
              {{ row.status === 1 ? '正常' : '禁用' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="last_login_at" label="最后登录" width="170">
          <template #default="{ row }">
            {{ row.last_login_at || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="150" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="showDialog(row)">编辑</el-button>
            <el-button v-if="row.role !== 'superadmin'" type="danger" link size="small" @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </div>
    
    <!-- 编辑弹窗 -->
    <el-dialog v-model="dialogVisible" :title="editingAdmin ? '编辑管理员' : '添加管理员'" width="500px">
      <el-form ref="formRef" :model="form" :rules="rules" label-width="80px">
        <el-form-item label="用户名" prop="username">
          <el-input v-model="form.username" :disabled="!!editingAdmin" placeholder="登录用户名" />
        </el-form-item>
        
        <el-form-item label="密码" :prop="editingAdmin ? '' : 'password'">
          <el-input v-model="form.password" type="password" :placeholder="editingAdmin ? '留空表示不修改' : '请输入密码'" show-password />
        </el-form-item>
        
        <el-form-item label="姓名">
          <el-input v-model="form.real_name" placeholder="真实姓名" />
        </el-form-item>
        
        <el-form-item label="邮箱">
          <el-input v-model="form.email" placeholder="邮箱地址" />
        </el-form-item>
        
        <el-form-item label="角色" prop="role">
          <el-select v-model="form.role" style="width: 100%">
            <el-option label="超级管理员" value="superadmin" />
            <el-option label="管理员" value="admin" />
            <el-option label="运营人员" value="operator" />
          </el-select>
        </el-form-item>
        
        <el-form-item label="状态">
          <el-switch v-model="form.status" :active-value="1" :inactive-value="0" />
        </el-form-item>
      </el-form>
      
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="handleSave">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox, type FormInstance, type FormRules } from 'element-plus'
import { getAdmins, createAdmin, updateAdmin, deleteAdmin, type Admin } from '@/api/admin'

const loading = ref(false)
const list = ref<Admin[]>([])

const dialogVisible = ref(false)
const formRef = ref<FormInstance>()
const editingAdmin = ref<Admin | null>(null)
const saving = ref(false)

const form = reactive({
  username: '',
  password: '',
  real_name: '',
  email: '',
  role: 'admin',
  status: 1,
})

const rules: FormRules = {
  username: [
    { required: true, message: '请输入用户名', trigger: 'blur' },
    { min: 3, max: 50, message: '用户名长度为3-50个字符', trigger: 'blur' },
  ],
  password: [
    { required: true, message: '请输入密码', trigger: 'blur' },
    { min: 6, message: '密码至少6个字符', trigger: 'blur' },
  ],
  role: [{ required: true, message: '请选择角色', trigger: 'change' }],
}

onMounted(() => {
  fetchList()
})

async function fetchList() {
  loading.value = true
  try {
    const res = await getAdmins()
    list.value = res.data.items
  } catch (error) {
    console.error('获取管理员列表失败', error)
  } finally {
    loading.value = false
  }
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

function showDialog(admin?: Admin) {
  editingAdmin.value = admin || null
  
  if (admin) {
    Object.assign(form, {
      username: admin.username,
      password: '',
      real_name: admin.real_name || '',
      email: admin.email || '',
      role: admin.role,
      status: admin.status,
    })
  } else {
    Object.assign(form, {
      username: '',
      password: '',
      real_name: '',
      email: '',
      role: 'admin',
      status: 1,
    })
  }
  
  dialogVisible.value = true
}

async function handleSave() {
  if (!formRef.value) return
  
  await formRef.value.validate(async (valid) => {
    if (!valid) return
    
    saving.value = true
    
    try {
      if (editingAdmin.value) {
        const data: any = { ...form }
        if (!data.password) delete data.password
        await updateAdmin(editingAdmin.value.id, data)
        ElMessage.success('保存成功')
      } else {
        await createAdmin(form)
        ElMessage.success('创建成功')
      }
      
      dialogVisible.value = false
      fetchList()
    } catch (error) {
      // 错误已处理
    } finally {
      saving.value = false
    }
  })
}

async function handleDelete(admin: Admin) {
  try {
    await ElMessageBox.confirm(`确定要删除管理员"${admin.username}"吗？`, '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning',
    })
    
    await deleteAdmin(admin.id)
    ElMessage.success('删除成功')
    fetchList()
  } catch (error) {
    // 用户取消
  }
}
</script>

<style scoped lang="scss">
.admins-page {
  max-width: 1200px;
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

.table-card {
  padding: var(--spacing-5);
}
</style>
