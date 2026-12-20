import type { DataResponse, Label, NearbyParams, NearbyPlace } from '@/shared/types/api'
import { apiGet, toQuery } from './client'

export async function fetchRegions(signal?: AbortSignal): Promise<Label[]> {
  return (await apiGet<DataResponse<Label[]>>('/regions', signal)).data
}

/**
 * 周辺の場所を近い順に取得する。座標はURLに載りログに残り得るため、
 * 約100m単位（小数第3位）に丸めてから送る。
 */
export async function fetchNearby(params: NearbyParams, signal?: AbortSignal): Promise<NearbyPlace[]> {
  const rounded = {
    ...params,
    latitude: Number(params.latitude.toFixed(3)),
    longitude: Number(params.longitude.toFixed(3)),
  }
  return (await apiGet<DataResponse<NearbyPlace[]>>(`/discovery/nearby${toQuery(rounded)}`, signal)).data
}
