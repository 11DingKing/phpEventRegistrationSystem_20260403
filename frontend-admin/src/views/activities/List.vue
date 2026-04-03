<template>
  <div class="activities-page">
    <div class="page-header">
      <div>
        <h1 class="page-title">活动管理</h1>
        <p class="page-desc">管理所有活动，包括创建、编辑、发布和下架</p>
      </div>
      <el-button type="primary" @click="router.push('/activities/create')">
        <el-icon><Plus /></el-icon>
        创建活动
      </el-button>
    </div>
    
    <!-- 筛选栏 -->
    <div class="filter-bar card">
      <el-form :model="filters" inline>
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 120px">
            <el-option label="草稿" :value="0" />
            <el-option label="已发布" :value="1" />
            <el-option label="已下架" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="关键词">
          <el-input v-model="filters.keyword" placeholder="活动标题" clearable style="width: 200px" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="fetchData">查询</el-button>
          <el-button @click="resetFilters">重置</el-button>
        </el-form-item>
      </el-form>
    </div>
    
    <!-- 活动列表 -->
    <div class="activity-list">
      <div v-for="activity in list" :key="activity.id" class="activity-card card">
        <div class="activity-cover">
          <img :src="activity.cover_image || defaultCover" :alt="activity.title" />
          <div class="activity-status">
            <el-tag :type="getStatusType(activity.status)" size="small">
              {{ getStatusText(activity.status) }}
            </el-tag>
          </div>
        </div>
        
        <div class="activity-content">
          <h3 class="activity-title">{{ activity.title }}</h3>
          <p class="activity-desc">{{ activity.description || '暂无描述' }}</p>
          
          <div class="activity-stats">
            <div class="stat-item">
              <el-icon><View /></el-icon>
              <span>{{ activity.view_count || 0 }} 浏览</span>
            </div>
            <div class="stat-item">
              <el-icon><User /></el-icon>
              <span>{{ activity.registration_count || 0 }} 报名</span>
            </div>
            <div class="stat-item">
              <el-icon><Coin /></el-icon>
              <span>¥{{ (activity.total_amount || 0).toFixed(2) }}</span>
            </div>
          </div>
          
          <div class="activity-time">
            <el-icon><Clock /></el-icon>
            <span>创建于 {{ formatDate(activity.created_at) }}</span>
          </div>
        </div>
        
        <div class="activity-actions">
          <el-button type="primary" link @click="router.push(`/activities/${activity.id}/edit`)">
            编辑
          </el-button>
          <el-button type="primary" link @click="router.push(`/activities/${activity.id}/packages`)">
            套餐
          </el-button>
          <el-button
            v-if="activity.status == 1"
            type="primary"
            link
            @click="handleCommand('entry', activity)"
          >
            报名入口
          </el-button>
          <el-button
            v-if="activity.status == 0"
            type="success"
            link
            @click="handleCommand('publish', activity)"
          >
            发布
          </el-button>
          <el-button
            v-if="activity.status == 1"
            type="warning"
            link
            @click="handleCommand('offline', activity)"
          >
            下架
          </el-button>
          <el-dropdown trigger="click" @command="(cmd: string) => handleCommand(cmd, activity)">
            <el-button type="primary" link>
              更多
              <el-icon><ArrowDown /></el-icon>
            </el-button>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="preview">预览</el-dropdown-item>
                <el-dropdown-item command="copy">复制</el-dropdown-item>
                <el-dropdown-item command="delete" divided>
                  <span style="color: var(--color-error)">删除</span>
                </el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </div>
      
      <el-empty v-if="!loading && list.length === 0" description="暂无活动" />
    </div>
    
    <!-- 分页 -->
    <div class="pagination" v-if="total > 0">
      <el-pagination
        v-model:current-page="pagination.page"
        v-model:page-size="pagination.page_size"
        :total="total"
        :page-sizes="[10, 20, 50]"
        layout="total, sizes, prev, pager, next"
        @change="fetchData"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  getActivities,
  deleteActivity,
  publishActivity,
  offlineActivity,
  copyActivity,
  type Activity,
} from '@/api/activity'
import dayjs from 'dayjs'

const router = useRouter()

const loading = ref(false)
const list = ref<Activity[]>([])
const total = ref(0)

const filters = reactive({
  status: undefined as number | undefined,
  keyword: '',
})

const pagination = reactive({
  page: 1,
  page_size: 10,
})

const defaultCover = 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=400'

onMounted(() => {
  fetchData()
})

async function fetchData() {
  loading.value = true
  try {
    const res = await getActivities({
      ...filters,
      ...pagination,
    })
    list.value = res.data.items
    total.value = res.data.pagination.total
  } catch (error) {
    console.error('获取活动列表失败', error)
  } finally {
    loading.value = false
  }
}

function resetFilters() {
  filters.status = undefined
  filters.keyword = ''
  pagination.page = 1
  fetchData()
}

function formatDate(date: string) {
  return dayjs(date).format('YYYY-MM-DD HH:mm')
}

function getStatusType(status: number) {
  const map: Record<number, string> = {
    0: 'info',
    1: 'success',
    2: 'warning',
  }
  return map[status] || 'info'
}

function getStatusText(status: number) {
  const map: Record<number, string> = {
    0: '草稿',
    1: '已发布',
    2: '已下架',
  }
  return map[status] || '未知'
}

async function handleCommand(command: string, activity: Activity) {
  switch (command) {
    case 'preview':
      // 在新窗口打开预览页面（添加 preview 参数）
      window.open(`/h5/${activity.slug}?preview=1`, '_blank')
      break
    case 'entry':
      // 已发布活动的报名入口（无 preview，可直接报名）
      window.open(`/h5/${activity.slug}`, '_blank')
      break
    case 'copy':
      await handleCopy(activity)
      break
    case 'publish':
      await handlePublish(activity)
      break
    case 'offline':
      await handleOffline(activity)
      break
    case 'delete':
      await handleDelete(activity)
      break
  }
}

async function handleCopy(activity: Activity) {
  try {
    await ElMessageBox.confirm(`确定要复制活动"${activity.title}"吗？`, '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
    })
    await copyActivity(activity.id)
    ElMessage.success('复制成功')
    fetchData()
  } catch (error) {
    // 用户取消或复制失败
  }
}

async function handlePublish(activity: Activity) {
  try {
    await ElMessageBox.confirm(`确定要发布活动"${activity.title}"吗？`, '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
    })
    await publishActivity(activity.id)
    ElMessage.success('发布成功')
    fetchData()
  } catch (error) {
    // 用户取消或发布失败
  }
}

async function handleOffline(activity: Activity) {
  try {
    await ElMessageBox.confirm(`确定要下架活动"${activity.title}"吗？`, '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning',
    })
    await offlineActivity(activity.id)
    ElMessage.success('下架成功')
    fetchData()
  } catch (error) {
    // 用户取消或下架失败
  }
}

async function handleDelete(activity: Activity) {
  try {
    await ElMessageBox.confirm(`确定要删除活动"${activity.title}"吗？此操作不可恢复！`, '警告', {
      confirmButtonText: '确定删除',
      cancelButtonText: '取消',
      type: 'error',
    })
    await deleteActivity(activity.id)
    ElMessage.success('删除成功')
    fetchData()
  } catch (error) {
    // 用户取消或删除失败
  }
}
</script>

<style scoped lang="scss">
.activities-page {
  animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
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

.filter-bar {
  padding: var(--spacing-4) var(--spacing-6);
  margin-bottom: var(--spacing-6);
  
  :deep(.el-form-item) {
    margin-bottom: 0;
  }
}

.activity-list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-4);
}

.activity-card {
  display: flex;
  gap: var(--spacing-6);
  padding: var(--spacing-5);
  transition: all var(--duration-normal) var(--ease-in-out);
  
  &:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
  }
  
  .activity-cover {
    flex-shrink: 0;
    width: 200px;
    height: 120px;
    border-radius: var(--radius-md);
    overflow: hidden;
    position: relative;
    
    img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .activity-status {
      position: absolute;
      top: var(--spacing-2);
      left: var(--spacing-2);
    }
  }
  
  .activity-content {
    flex: 1;
    min-width: 0;
    
    .activity-title {
      font-size: var(--text-lg);
      font-weight: var(--font-semibold);
      color: var(--color-gray-900);
      margin-bottom: var(--spacing-2);
    }
    
    .activity-desc {
      font-size: var(--text-sm);
      color: var(--color-gray-500);
      margin-bottom: var(--spacing-3);
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    
    .activity-stats {
      display: flex;
      gap: var(--spacing-6);
      margin-bottom: var(--spacing-3);
      
      .stat-item {
        display: flex;
        align-items: center;
        gap: var(--spacing-1);
        font-size: var(--text-sm);
        color: var(--color-gray-600);
      }
    }
    
    .activity-time {
      display: flex;
      align-items: center;
      gap: var(--spacing-1);
      font-size: var(--text-xs);
      color: var(--color-gray-400);
    }
  }
  
  .activity-actions {
    flex-shrink: 0;
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: var(--spacing-1);
  }
}

.pagination {
  margin-top: var(--spacing-6);
  display: flex;
  justify-content: flex-end;
}
</style>
