import request from './request'

export interface WechatConfig {
  id: number
  app_id: string
  app_secret_masked?: string
  mch_id: string
  api_key_masked?: string
  api_v3_key_masked?: string
  notify_url: string
  status: number
  updated_at: string
}

// 获取微信配置
export function getWechatConfig() {
  return request.get<any, { code: number; data: WechatConfig }>('/wechat/config')
}

// 更新微信配置
export function updateWechatConfig(data: Partial<WechatConfig>) {
  return request.put('/wechat/config', data)
}

// 测试微信配置
export function testWechatConfig() {
  return request.post('/wechat/config/test')
}

// 上传微信证书
export function uploadWechatCert(formData: FormData) {
  return request.post('/wechat/config/cert', formData, {
    headers: {
      'Content-Type': 'multipart/form-data',
    },
  })
}
