import type {
  AdminContentDetail,
  AdminContentInput,
  AdminContentRow,
  AdminProfile,
  CandidateSummary,
  CursorPage,
  DataResponse,
  GoogleLinkTarget,
  MediaItem,
  PlacePhotoTarget,
  PlaceCandidate,
  ReviewStatus,
} from '@/shared/types/api'
import { ApiError, apiDelete, apiGet, apiPost, apiPut, apiUpload, toQuery } from './client'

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

export async function fetchPlacePhotoTargets(): Promise<PlacePhotoTarget[]> {
  return (await apiGet<DataResponse<PlacePhotoTarget[]>>('/admin/place-photos')).data
}

export interface PhotoUpload {
  file: File
  attribution: string
  license: string
  sourceUrl?: string
}

export async function uploadPlacePhoto(placeId: string, upload: PhotoUpload): Promise<MediaItem & { id: number }> {
  const form = new FormData()
  form.append('file', upload.file)
  form.append('attribution', upload.attribution)
  form.append('license', upload.license)
  if (upload.sourceUrl) form.append('source_url', upload.sourceUrl)
  return (await apiUpload<DataResponse<MediaItem & { id: number }>>(`/admin/places/${placeId}/photos`, form)).data
}

export function deletePlacePhoto(placeId: string, mediaId: number): Promise<void> {
  return apiDelete(`/admin/places/${placeId}/photos/${mediaId}`)
}

export async function fetchAdminContents(): Promise<AdminContentRow[]> {
  return (await apiGet<DataResponse<AdminContentRow[]>>('/admin/contents')).data
}

export async function fetchAdminContent(id: string): Promise<AdminContentDetail> {
  return (await apiGet<DataResponse<AdminContentDetail>>(`/admin/contents/${id}`)).data
}

export async function saveAdminContent(id: string, input: AdminContentInput): Promise<AdminContentDetail> {
  return (await apiPut<DataResponse<AdminContentDetail>>(`/admin/contents/${id}`, input)).data
}

export async function createAdminContent(title: string, placeId: string | null): Promise<AdminContentDetail> {
  return (await apiPost<DataResponse<AdminContentDetail>>('/admin/contents', { title, place_id: placeId })).data
}
