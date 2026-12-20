import type { HealthResponse } from '@/shared/types/api'
import { ApiError, apiGet } from './client'

/** 503（DB/PostGIS異常）でも本文を読めるよう、degraded は例外にせず返す。 */
export async function fetchHealth(signal?: AbortSignal): Promise<HealthResponse> {
  try {
    return await apiGet<HealthResponse>('/health', signal)
  } catch (error) {
    if (error instanceof ApiError && error.status === 503) {
      return error.body as HealthResponse
    }
    throw error
  }
}
