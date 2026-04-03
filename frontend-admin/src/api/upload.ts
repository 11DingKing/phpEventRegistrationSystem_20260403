import request from './request'

export interface UploadResult {
  url: string
  name: string
  size: number
  type: string
}

// 上传图片
export function uploadImage(file: File) {
  const formData = new FormData()
  formData.append('file', file)
  
  return request.post<any, { code: number; data: UploadResult }>('/upload/image', formData, {
    headers: {
      'Content-Type': 'multipart/form-data',
    },
  })
}

// 上传文件
export function uploadFile(file: File) {
  const formData = new FormData()
  formData.append('file', file)
  
  return request.post<any, { code: number; data: UploadResult }>('/upload/file', formData, {
    headers: {
      'Content-Type': 'multipart/form-data',
    },
  })
}
