import request from './request'

export interface MailConfig {
  id: number
  mail_driver: string
  smtp_host: string
  smtp_port: number
  smtp_username: string
  smtp_password: string
  smtp_encryption: string
  mail_from_address: string
  mail_from_name: string
  status: number
  smtp_password_masked?: string
  smtp_username_masked?: string
  created_at: string
  updated_at: string
}

// 获取邮件配置
export function getMailConfig() {
  return request.get<any, { code: number; data: MailConfig }>('/mail/config')
}

// 更新邮件配置
export function updateMailConfig(data: Partial<MailConfig>) {
  return request.put('/mail/config', data)
}

// 测试邮件配置
export function testMailConfig(data: { test_email: string }) {
  return request.post('/mail/config/test', data)
}
