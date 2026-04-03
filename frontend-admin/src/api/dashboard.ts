import request from './request'

export interface DashboardStats {
  activities: {
    total: number
    published: number
    draft: number
    today_new: number
  }
  registrations: {
    total: number
    paid: number
    pending: number
    cancelled: number
    refunded: number
    today_new: number
    today_paid: number
  }
  revenue: {
    total: number
    today: number
    month: number
    refund: number
  }
  daily_trend: Array<{
    date: string
    registrations: number
    revenue: number
  }>
  recent_registrations: Array<{
    id: number
    order_no: string
    activity_title: string
    package_name: string
    amount: number
    payment_status: string
    form_data: Record<string, any>
    created_at: string
  }>
}

// 获取仪表盘统计数据
export function getDashboardStats() {
  return request.get<any, { code: number; data: DashboardStats }>('/dashboard/stats')
}
