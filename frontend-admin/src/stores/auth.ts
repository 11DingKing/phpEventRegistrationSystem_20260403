import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { login as loginApi, logout as logoutApi, getProfile } from '@/api/auth'
import type { LoginParams, UserProfile } from '@/api/auth'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('token'))
  const user = ref<UserProfile | null>(
    localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!) : null
  )
  
  const isLoggedIn = computed(() => !!token.value)
  const isSuperAdmin = computed(() => user.value?.role === 'superadmin')
  
  async function login(params: LoginParams) {
    const res = await loginApi(params)
    
    token.value = res.data.token
    user.value = res.data.user as UserProfile
    
    localStorage.setItem('token', res.data.token)
    localStorage.setItem('user', JSON.stringify(res.data.user))
    
    return res
  }
  
  async function logout() {
    try {
      await logoutApi()
    } catch (e) {
      // 忽略错误
    }
    
    token.value = null
    user.value = null
    localStorage.removeItem('token')
    localStorage.removeItem('user')
  }
  
  async function fetchProfile() {
    const res = await getProfile()
    user.value = res.data
    localStorage.setItem('user', JSON.stringify(res.data))
    return res.data
  }
  
  return {
    token,
    user,
    isLoggedIn,
    isSuperAdmin,
    login,
    logout,
    fetchProfile,
  }
})
