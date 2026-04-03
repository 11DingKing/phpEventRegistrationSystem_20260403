import request from './request'

export interface Activity {
  id: number
  title: string
  slug: string
  description: string
  content: string
  cover_image: string
  share_title: string
  share_desc: string
  share_image: string
  status: number
  start_time: string
  end_time: string
  view_count: number
  registration_count?: number
  paid_count?: number
  total_amount?: number
  created_at: string
  updated_at: string
  banners?: Banner[]
  packages?: Package[]
}

export interface Banner {
  id: number
  activity_id: number
  image_url: string
  link_url: string
  sort_order: number
  status: number
}

export interface Package {
  id: number
  activity_id: number
  name: string
  description: string
  payment_type: 'free' | 'fixed' | 'custom'
  fixed_amount: number
  min_amount: number
  max_amount: number
  stock: number
  sold_count: number
  sort_order: number
  status: number
  fields?: FormField[]
}

export interface FormField {
  id?: number
  package_id?: number
  field_name: string
  field_label: string
  field_type: string
  field_options?: string[] | null
  validation_rules?: Record<string, any> | null
  placeholder?: string
  default_value?: string
  is_required: number
  sort_order?: number
}

export interface ActivityListParams {
  page?: number
  page_size?: number
  status?: number | string
  keyword?: string
}

// 获取活动列表
export function getActivities(params: ActivityListParams = {}) {
  return request.get('/activities', { params })
}

// 获取活动详情
export function getActivity(id: number) {
  return request.get<any, { code: number; data: Activity }>(`/activities/${id}`)
}

// 创建活动
export function createActivity(data: Partial<Activity>) {
  return request.post('/activities', data)
}

// 更新活动
export function updateActivity(id: number, data: Partial<Activity>) {
  return request.put(`/activities/${id}`, data)
}

// 删除活动
export function deleteActivity(id: number) {
  return request.delete(`/activities/${id}`)
}

// 发布活动
export function publishActivity(id: number) {
  return request.post(`/activities/${id}/publish`)
}

// 下架活动
export function offlineActivity(id: number) {
  return request.post(`/activities/${id}/offline`)
}

// 复制活动
export function copyActivity(id: number) {
  return request.post(`/activities/${id}/copy`)
}

// 获取活动统计
export function getActivityStats(id: number) {
  return request.get(`/activities/${id}/stats`)
}

// ========== 轮播图 ==========

// 获取轮播图
export function getBanners(activityId: number) {
  return request.get(`/activities/${activityId}/banners`)
}

// 添加轮播图
export function addBanner(activityId: number, data: Partial<Banner>) {
  return request.post(`/activities/${activityId}/banners`, data)
}

// 更新轮播图
export function updateBanner(id: number, data: Partial<Banner>) {
  return request.put(`/banners/${id}`, data)
}

// 删除轮播图
export function deleteBanner(id: number) {
  return request.delete(`/banners/${id}`)
}

// ========== 套餐 ==========

// 获取套餐列表
export function getPackages(activityId: number) {
  return request.get(`/activities/${activityId}/packages`)
}

// 获取套餐详情
export function getPackage(id: number) {
  return request.get<any, { code: number; data: Package }>(`/packages/${id}`)
}

// 创建套餐
export function createPackage(activityId: number, data: Partial<Package>) {
  return request.post(`/activities/${activityId}/packages`, data)
}

// 更新套餐
export function updatePackage(id: number, data: Partial<Package>) {
  return request.put(`/packages/${id}`, data)
}

// 删除套餐
export function deletePackage(id: number) {
  return request.delete(`/packages/${id}`)
}

// ========== 表单字段 ==========

// 获取表单字段
export function getFormFields(packageId: number) {
  return request.get(`/packages/${packageId}/fields`)
}

// 保存表单字段
export function saveFormFields(packageId: number, fields: FormField[]) {
  return request.post(`/packages/${packageId}/fields`, { fields })
}

// 获取字段类型列表
export function getFieldTypes() {
  return request.get('/form-fields/types')
}
