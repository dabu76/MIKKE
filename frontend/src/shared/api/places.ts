import type { ContentSummary, CursorPage, DataResponse, ListParams, Place } from '@/shared/types/api'
import { apiGet, toQuery } from './client'

export function fetchPlaces(params: ListParams = {}, signal?: AbortSignal): Promise<CursorPage<Place>> {
  return apiGet(`/places${toQuery(params)}`, signal)
}

export async function fetchPlace(id: string, signal?: AbortSignal): Promise<Place> {
  return (await apiGet<DataResponse<Place>>(`/places/${encodeURIComponent(id)}`, signal)).data
}

export function fetchPlaceContents(
  id: string,
  params: ListParams = {},
  signal?: AbortSignal,
): Promise<CursorPage<ContentSummary>> {
  return apiGet(`/places/${encodeURIComponent(id)}/contents${toQuery(params)}`, signal)
}
