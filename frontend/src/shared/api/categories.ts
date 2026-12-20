import type { Category, DataResponse } from '@/shared/types/api'
import { apiGet } from './client'

export async function fetchCategories(signal?: AbortSignal): Promise<Category[]> {
  return (await apiGet<DataResponse<Category[]>>('/categories', signal)).data
}
