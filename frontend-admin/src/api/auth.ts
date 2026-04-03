import request from './request'

export interface LoginParams {
  username: string
  password: string
}

export interface LoginResult {
  token: string
  user: {
    id: number
    username: string
    email: string
    real_name: string
    role: string
  }
}

export interface UserProfile {
  id: number
  username: string
  email: string
  real_name: string
  role: string
  status: number
  last_login_at: string
  created_at: string
}

// 登录
export function login(data: LoginParams) {
  return request.post<any, { code: number; message: string; data: LoginResult }>('/auth/login', data)
}

// 退出登录
export function logout() {
  return request.post('/auth/logout')
}

// 获取当前用户信息
export function getProfile() {
  return request.get<any, { code: number; message: string; data: UserProfile }>('/auth/profile')
}

// 修改密码
export function changePassword(data: { old_password: string; new_password: string }) {
  return request.put('/auth/password', data)
}

// 请求重置密码（发送邮件）
export function resetPasswordRequest(data: { email: string; reset_base_url?: string }) {
  return request.post('/auth/reset-password', data)
}

// 确认重置密码
export function resetPasswordConfirm(data: { token: string; password: string }) {
  return request.post('/auth/reset-password/confirm', data)
}
