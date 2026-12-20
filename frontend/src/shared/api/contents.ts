import type { ContentDetail, ContentSummary, CursorPage, DataResponse, ListParams } from '@/shared/types/api'
import { apiGet, toQuery } from './client'

export function fetchContents(
  params: ListParams = {},
  signal?: AbortSignal,
): Promise<CursorPage<ContentSummary>> {
  return apiGet(`/contents${toQuery(params)}`, signal)
}

export async function fetchContent(id: string, signal?: AbortSignal): Promise<ContentDetail> {
  return (await apiGet<DataResponse<ContentDetail>>(`/contents/${encodeURIComponent(id)}`, signal)).data
}
