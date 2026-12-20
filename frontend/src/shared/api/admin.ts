import type { AdminProfile, DataResponse } from '@/shared/types/api'
import { ApiError, apiGet, apiPost } from './client'

/** ログイン中の管理者。未ログインなら null。 */
export async function fetchAdmin(): Promise<AdminProfile | null> {
  try {
    return (await apiGet<DataResponse<AdminProfile>>('/admin/me')).data
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null
    throw error
  }
}

export async function login(email: string, password: string): Promise<AdminProfile> {
  return (await apiPost<DataResponse<AdminProfile>>('/admin/login', { email, password })).data
}

export function logout(): Promise<null> {
  return apiPost('/admin/logout')
}
