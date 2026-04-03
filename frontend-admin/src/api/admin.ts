import request from './request'

export interface Admin {
  id: number
  username: string
  email: string
  real_name: string
  role: string
  status: number
  last_login_at: string
  created_at: string
  updated_at: string
}

export interface LoginLog {
  id: number
  admin_id: number
  ip_address: string
  user_agent: string
  device_info: string
  login_status: number
  created_at: string
}

// 获取管理员列表
export function getAdmins(params: { page?: number; page_size?: number; status?: number; role?: string } = {}) {
  return request.get('/admins', { params })
}

// 获取管理员详情
export function getAdmin(id: number) {
  return request.get<any, { code: number; data: Admin }>(`/admins/${id}`)
}

// 创建管理员
export function createAdmin(data: Partial<Admin> & { password: string }) {
  return request.post('/admins', data)
}

// 更新管理员
export function updateAdmin(id: number, data: Partial<Admin> & { password?: string }) {
  return request.put(`/admins/${id}`, data)
}

// 删除管理员
export function deleteAdmin(id: number) {
  return request.delete(`/admins/${id}`)
}

// 获取登录日志
export function getLoginLogs(adminId: number, params: { limit?: number } = {}) {
  return request.get<any, { code: number; data: LoginLog[] }>(`/admins/${adminId}/logs`, { params })
}
