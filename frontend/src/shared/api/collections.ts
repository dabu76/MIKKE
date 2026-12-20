import type { Collection, ContentSummary, CursorPage, DataResponse } from '@/shared/types/api'
import { apiGet, toQuery } from './client'

type PageParams = { limit?: number; cursor?: string }

export async function fetchFeaturedCollection(signal?: AbortSignal): Promise<Collection | null> {
  return (await apiGet<DataResponse<Collection | null>>('/collections/featured', signal)).data
}

export function fetchCollections(params: PageParams = {}, signal?: AbortSignal): Promise<CursorPage<Collection>> {
  return apiGet(`/collections${toQuery(params)}`, signal)
}

export function fetchCollectionContents(
  id: string,
  params: PageParams = {},
  signal?: AbortSignal,
): Promise<CursorPage<ContentSummary>> {
  return apiGet(`/collections/${encodeURIComponent(id)}/contents${toQuery(params)}`, signal)
}
