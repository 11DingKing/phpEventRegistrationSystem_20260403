import request from "./request";

export interface Registration {
  id: number;
  activity_id: number;
  package_id: number;
  order_no: string;
  form_data: Record<string, any>;
  amount: number;
  payment_status: "pending" | "paid" | "cancelled" | "refunded" | "closed";
  wechat_transaction_id: string | null;
  paid_at: string | null;
  refund_amount: number;
  refund_at: string | null;
  refund_reason: string | null;
  ip_address: string;
  created_at: string;
  updated_at: string;
  activity_title?: string;
  package_name?: string;
}

export interface RegistrationListParams {
  page?: number;
  page_size?: number;
  activity_id?: number;
  payment_status?: string;
  order_no?: string;
  start_date?: string;
  end_date?: string;
}

export interface RegistrationStats {
  total: number;
  paid_count: number;
  cancelled_count: number;
  refunded_count: number;
  status_stats: Record<string, number>;
  total_amount: number;
  paid_amount: number;
  refund_amount: number;
}

export interface ActivityRegistrationStats {
  registration_count: number;
  paid_count: number;
  pending_count: number;
  cancelled_count: number;
  remaining: number;
  total_stock: number;
  total_sold: number;
  has_unlimited: boolean;
}

// 获取报名列表
export function getRegistrations(params: RegistrationListParams = {}) {
  return request.get("/registrations", { params });
}

// 获取报名详情
export function getRegistration(id: number) {
  return request.get<any, { code: number; data: Registration }>(
    `/registrations/${id}`,
  );
}

// 更新报名状态
export function updateRegistrationStatus(
  id: number,
  data: {
    payment_status: string;
    refund_amount?: number;
    refund_reason?: string;
  },
) {
  return request.put(`/registrations/${id}/status`, data);
}

// 导出报名数据
export function exportRegistrations(data: Partial<RegistrationListParams>) {
  return request.post("/registrations/export", data);
}

// 获取报名统计
export function getRegistrationStats(params: { activity_id?: number } = {}) {
  return request.get("/registrations/stats", { params });
}

// 获取活动报名统计（供前台活动详情页使用）
export function getActivityRegistrationStats(activityId: number) {
  return request.get<any, { code: number; data: ActivityRegistrationStats }>(
    `/registrations/activity/${activityId}/stats`,
  );
}
