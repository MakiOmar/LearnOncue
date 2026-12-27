import { i18n } from '@/i18n'
import { mediaAPI } from '@/services/api'

export const MEDIA_EXTENSIONS = [
  'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg',
  'mp4', 'mpeg', 'mpg', 'mov', 'avi', 'webm', 'mkv',
  'mp3', 'wav', 'ogg',
  'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt',
  'zip', 'rar', '7z',
]
export const MEDIA_ACCEPT = MEDIA_EXTENSIONS.map((ext) => `.${ext}`).join(',')
export const MEDIA_MAX_MB = 100

export function fileExtension(name?: string | null): string {
  const clean = String(name || '').split(/[?#]/)[0]
  const base = clean.split('/').pop() || ''
  const dot = base.lastIndexOf('.')
  return dot > 0 ? base.slice(dot + 1).toLowerCase() : ''
}

export function mediaFileName(media: any): string {
  return media?.original_filename || media?.filename || media?.title || ''
}

export async function uploadMediaFile(file: File, onProgress?: (percent: number) => void, fields: Record<string, string> = {}) {
  const data = new FormData()
  data.append('file', file)
  for (const [key, value] of Object.entries(fields)) data.append(key, value)
  const response = await mediaAPI.uploadMedia(data, onProgress)
  return response.data.data
}

export function mediaTypeLabel(media: any): string {
  const type = i18n.global.t(`media.type_${media?.type || 'other'}`)
  const extension = fileExtension(mediaFileName(media)).toUpperCase()
  return extension ? `${extension} · ${type}` : type
}
