import type {
  AdminProfile,
  CandidateSummary,
  CursorPage,
  DataResponse,
  GoogleLinkTarget,
  PlaceCandidate,
  ReviewStatus,
} from '@/shared/types/api'
import { ApiError, apiGet, apiPost, toQuery } from './client'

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

export async function fetchCandidateSummary(signal?: AbortSignal): Promise<CandidateSummary> {
  return (await apiGet<DataResponse<CandidateSummary>>('/admin/candidates/summary', signal)).data
}

export interface CandidateQuery {
  review: ReviewStatus
  near?: boolean
  q?: string
  cursor?: string | null
}

export function fetchCandidates(query: CandidateQuery, signal?: AbortSignal): Promise<CursorPage<PlaceCandidate>> {
  return apiGet(
    `/admin/candidates${toQuery({ review: query.review, near: query.near ? 1 : undefined, q: query.q?.trim(), cursor: query.cursor })}`,
    signal,
  )
}

export async function reviewCandidate(id: number, decision: ReviewStatus): Promise<PlaceCandidate> {
  return (await apiPost<DataResponse<PlaceCandidate>>(`/admin/candidates/${id}/review`, { decision })).data
}

export async function fetchGoogleLinkTargets(): Promise<GoogleLinkTarget[]> {
  return (await apiGet<DataResponse<GoogleLinkTarget[]>>('/admin/google-places')).data
}

export function linkGooglePlace(target: Pick<GoogleLinkTarget, 'kind' | 'id'>, googlePlaceId: string | null): Promise<unknown> {
  return apiPost('/admin/google-places', { kind: target.kind, id: target.id, google_place_id: googlePlaceId })
}
