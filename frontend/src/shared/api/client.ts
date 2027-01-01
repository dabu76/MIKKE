/**
 * APIクライアント（Fetch）。Axiosとどちらにするかは設計上「実装時に統一」のため、
 * ここでは標準のFetchだけで薄く包み、呼び出し側が実装方式に依存しないようにする。
 */
import type { ApiErrorBody } from '@/shared/types/api'

const BASE_URL = '/api/v1'

export class ApiError extends Error {
  readonly status: number
  readonly body: unknown

  constructor(status: number, body: unknown) {
    super(`API request failed with status ${status}`)
    this.name = 'ApiError'
    this.status = status
    this.body = body
  }

  /** API共通形式のエラー内容。プロキシのエラーページなど形式が違う場合は null。 */
  get detail(): ApiErrorBody['error'] | null {
    const error = (this.body as Partial<ApiErrorBody> | null)?.error
    return typeof error?.code === 'string' ? error : null
  }
}

async function parseBody(response: Response): Promise<unknown> {
  const text = await response.text()
  if (!text) return null
  try {
    return JSON.parse(text)
  } catch {
    return text
  }
}

export async function apiGet<T>(path: string, signal?: AbortSignal): Promise<T> {
  const response = await fetch(`${BASE_URL}${path}`, {
    headers: { Accept: 'application/json' },
    signal,
  })
  const body = await parseBody(response)
  if (!response.ok) throw new ApiError(response.status, body)
  return body as T
}

function xsrfToken(): string {
  const value = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='))
  return value ? decodeURIComponent(value.slice('XSRF-TOKEN='.length)) : ''
}

/** 管理者向けの更新。Cookieのセッションで認証し、CSRFトークンを付ける。本文のない応答は null。 */
export async function apiPost<T>(path: string, data?: object): Promise<T> {
  const response = await fetch(`${BASE_URL}${path}`, {
    method: 'POST',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
    body: JSON.stringify(data ?? {}),
  })
  const body = await parseBody(response)
  if (!response.ok) throw new ApiError(response.status, body)
  return body as T
}

/** 管理者向けの上書き保存（PUT）。 */
export async function apiPut<T>(path: string, data: object): Promise<T> {
  const response = await fetch(`${BASE_URL}${path}`, {
    method: 'PUT',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
    body: JSON.stringify(data),
  })
  const body = await parseBody(response)
  if (!response.ok) throw new ApiError(response.status, body)
  return body as T
}

/** 管理者向けのファイル送信（multipart）。 */
export async function apiUpload<T>(path: string, form: FormData): Promise<T> {
  const response = await fetch(`${BASE_URL}${path}`, {
    method: 'POST',
    headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
    body: form,
  })
  const body = await parseBody(response)
  if (!response.ok) throw new ApiError(response.status, body)
  return body as T
}

/** 管理者向けの削除。 */
export async function apiDelete(path: string): Promise<void> {
  const response = await fetch(`${BASE_URL}${path}`, {
    method: 'DELETE',
    headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
  })
  if (!response.ok) throw new ApiError(response.status, await parseBody(response))
}

/** 未指定・空文字の項目を除いてクエリ文字列を作る（例: "?limit=20"）。 */
export function toQuery(params: object): string {
  const query = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null && value !== '') query.set(key, String(value))
  }
  const text = query.toString()
  return text ? `?${text}` : ''
}
