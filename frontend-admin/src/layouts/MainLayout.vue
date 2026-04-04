<template>
  <el-container class="main-layout">
    <!-- 侧边栏 -->
    <el-aside :width="isCollapsed ? '64px' : '240px'" class="sidebar">
      <div class="logo">
        <el-icon :size="28" color="#fff"><Calendar /></el-icon>
        <span v-show="!isCollapsed" class="logo-text">活动报名系统</span>
      </div>
      
      <el-menu
        :default-active="activeMenu"
        :collapse="isCollapsed"
        :collapse-transition="false"
        router
        class="sidebar-menu"
        background-color="#1E293B"
        text-color="#94A3B8"
        active-text-color="#3B82F6"
      >
        <el-menu-item index="/dashboard">
          <el-icon><Odometer /></el-icon>
          <template #title>仪表盘</template>
        </el-menu-item>
        
        <el-menu-item index="/activities">
          <el-icon><Calendar /></el-icon>
          <template #title>活动管理</template>
        </el-menu-item>
        
        <el-menu-item index="/registrations">
          <el-icon><Document /></el-icon>
          <template #title>报名管理</template>
        </el-menu-item>
        
        <el-sub-menu index="settings">
          <template #title>
            <el-icon><Setting /></el-icon>
            <span>系统设置</span>
          </template>
          <el-menu-item index="/settings/wechat">微信配置</el-menu-item>
          <el-menu-item index="/settings/mail">邮件配置</el-menu-item>
          <el-menu-item index="/settings/admins" v-if="authStore.isSuperAdmin">管理员</el-menu-item>
          <el-menu-item index="/settings/profile">个人设置</el-menu-item>
        </el-sub-menu>
      </el-menu>
    </el-aside>
    
    <el-container class="main-container">
      <!-- 顶部栏 -->
      <el-header class="header">
        <div class="header-left">
          <el-icon
            :size="20"
            class="collapse-btn"
            @click="isCollapsed = !isCollapsed"
          >
            <component :is="isCollapsed ? 'Expand' : 'Fold'" />
          </el-icon>
          
          <el-breadcrumb separator="/">
            <el-breadcrumb-item :to="{ path: '/' }">首页</el-breadcrumb-item>
            <el-breadcrumb-item v-if="currentRoute.meta?.title">
              {{ currentRoute.meta.title }}
            </el-breadcrumb-item>
          </el-breadcrumb>
        </div>
        
        <div class="header-right">
          <el-dropdown @command="handleCommand">
            <div class="user-info">
              <el-avatar :size="32" :src="undefined" class="avatar">
                {{ authStore.user?.username?.charAt(0).toUpperCase() }}
              </el-avatar>
              <span class="username">{{ authStore.user?.real_name || authStore.user?.username }}</span>
              <el-icon><ArrowDown /></el-icon>
            </div>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="profile">
                  <el-icon><User /></el-icon>
                  个人设置
                </el-dropdown-item>
                <el-dropdown-item divided command="logout">
                  <el-icon><SwitchButton /></el-icon>
                  退出登录
                </el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </el-header>
      
      <!-- 内容区域 -->
      <el-main class="main-content">
        <router-view v-slot="{ Component }">
          <transition name="slide-fade" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </el-main>
    </el-container>
  </el-container>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { ElMessageBox } from 'element-plus'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const isCollapsed = ref(false)

const currentRoute = computed(() => route)
const activeMenu = computed(() => {
  const matched = route.matched
  if (matched.length > 1) {
    return matched[1].path
  }
  return route.path
})

function handleCommand(command: string) {
  if (command === 'profile') {
    router.push('/settings/profile')
  } else if (command === 'logout') {
    ElMessageBox.confirm('确定要退出登录吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning',
    }).then(async () => {
      await authStore.logout()
      router.push('/login')
    })
  }
}
</script>

<style scoped lang="scss">
.main-layout {
  min-height: 100vh;
}

.sidebar {
  background: linear-gradient(180deg, #1E293B 0%, #0F172A 100%);
  box-shadow: 2px 0 8px rgba(0, 0, 0, 0.15);
  transition: width var(--duration-normal) var(--ease-in-out);
  overflow: hidden;
  
  .logo {
    height: var(--header-height);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--spacing-3);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    
    .logo-text {
      color: white;
      font-size: var(--text-lg);
      font-weight: var(--font-semibold);
      white-space: nowrap;
    }
  }
  
  .sidebar-menu {
    border-right: none;
    
    :deep(.el-menu-item),
    :deep(.el-sub-menu__title) {
      &:hover {
        background-color: rgba(59, 130, 246, 0.1) !important;
      }
    }
    
    :deep(.el-menu-item.is-active) {
      background: linear-gradient(90deg, rgba(59, 130, 246, 0.2) 0%, transparent 100%);
      border-left: 3px solid var(--color-primary);
    }
  }
}

.main-container {
  background-color: var(--color-gray-100);
}

.header {
  background: white;
  box-shadow: var(--shadow-sm);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 var(--spacing-6);
  
  .header-left {
    display: flex;
    align-items: center;
    gap: var(--spacing-4);
    
    .collapse-btn {
      cursor: pointer;
      color: var(--color-gray-500);
      transition: color var(--duration-fast);
      
      &:hover {
        color: var(--color-primary);
      }
    }
  }
  
  .header-right {
    .user-info {
      display: flex;
      align-items: center;
      gap: var(--spacing-2);
      cursor: pointer;
      padding: var(--spacing-1) var(--spacing-2);
      border-radius: var(--radius-md);
      transition: background-color var(--duration-fast);
      
      &:hover {
        background-color: var(--color-gray-100);
      }
      
      .avatar {
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
        color: white;
        font-weight: var(--font-semibold);
      }
      
      .username {
        color: var(--color-gray-700);
        font-weight: var(--font-medium);
      }
    }
  }
}

.main-content {
  padding: var(--spacing-6);
  min-height: calc(100vh - var(--header-height));
}
</style>
