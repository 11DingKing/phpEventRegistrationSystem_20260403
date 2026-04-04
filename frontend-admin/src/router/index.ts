import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes: RouteRecordRaw[] = [
  // H5 活动页面（公开访问）
  {
    path: '/h5/:slug',
    name: 'H5Activity',
    component: () => import('@/views/h5/Activity.vue'),
    meta: { requiresAuth: false, title: '活动详情' },
  },
  {
    path: '/h5/order/:orderNo',
    name: 'H5Order',
    component: () => import('@/views/h5/Order.vue'),
    meta: { requiresAuth: false, title: '订单详情' },
  },
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/Login.vue'),
    meta: { requiresAuth: false, title: '登录' },
  },
  {
    path: '/reset-password',
    name: 'ResetPasswordRequest',
    component: () => import('@/views/ResetPasswordRequest.vue'),
    meta: { requiresAuth: false, title: '忘记密码' },
  },
  {
    path: '/reset-password/confirm',
    name: 'ResetPasswordConfirm',
    component: () => import('@/views/ResetPasswordConfirm.vue'),
    meta: { requiresAuth: false, title: '设置新密码' },
  },
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    redirect: '/dashboard',
    meta: { requiresAuth: true },
    children: [
      {
        path: 'dashboard',
        name: 'Dashboard',
        component: () => import('@/views/Dashboard.vue'),
        meta: { title: '仪表盘', icon: 'Odometer' },
      },
      {
        path: 'activities',
        name: 'Activities',
        component: () => import('@/views/activities/List.vue'),
        meta: { title: '活动管理', icon: 'Calendar' },
      },
      {
        path: 'activities/create',
        name: 'ActivityCreate',
        component: () => import('@/views/activities/Edit.vue'),
        meta: { title: '创建活动', hidden: true },
      },
      {
        path: 'activities/:id/edit',
        name: 'ActivityEdit',
        component: () => import('@/views/activities/Edit.vue'),
        meta: { title: '编辑活动', hidden: true },
      },
      {
        path: 'activities/:id/packages',
        name: 'ActivityPackages',
        component: () => import('@/views/activities/Packages.vue'),
        meta: { title: '套餐管理', hidden: true },
      },
      {
        path: 'registrations',
        name: 'Registrations',
        component: () => import('@/views/registrations/List.vue'),
        meta: { title: '报名管理', icon: 'Document' },
      },
      {
        path: 'registrations/:id',
        name: 'RegistrationDetail',
        component: () => import('@/views/registrations/Detail.vue'),
        meta: { title: '报名详情', hidden: true },
      },
      {
        path: 'settings',
        name: 'Settings',
        redirect: '/settings/wechat',
        meta: { title: '系统设置', icon: 'Setting' },
        children: [
          {
            path: 'wechat',
            name: 'WechatConfig',
            component: () => import('@/views/settings/WechatConfig.vue'),
            meta: { title: '微信配置' },
          },
          {
            path: 'mail',
            name: 'MailConfig',
            component: () => import('@/views/settings/MailConfig.vue'),
            meta: { title: '邮件配置' },
          },
          {
            path: 'admins',
            name: 'Admins',
            component: () => import('@/views/settings/Admins.vue'),
            meta: { title: '管理员' },
          },
          {
            path: 'profile',
            name: 'Profile',
            component: () => import('@/views/settings/Profile.vue'),
            meta: { title: '个人设置' },
          },
        ],
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'NotFound',
    component: () => import('@/views/NotFound.vue'),
    meta: { requiresAuth: false, title: '页面不存在' },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

// 路由守卫
router.beforeEach((to, from, next) => {
  const authStore = useAuthStore()
  const requiresAuth = to.meta.requiresAuth !== false
  
  // 设置页面标题
  document.title = `${to.meta.title || ''} - 活动报名管理系统`
  
  if (requiresAuth && !authStore.isLoggedIn) {
    next({ name: 'Login', query: { redirect: to.fullPath } })
  } else if (to.name === 'Login' && authStore.isLoggedIn) {
    next({ name: 'Dashboard' })
  } else {
    next()
  }
})

export default router
