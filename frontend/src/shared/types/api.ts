export interface HealthResponse {
  status: 'ok' | 'degraded'
  database: boolean
  postgis: boolean
}

/** 単体・全件取得の成功レスポンス。 */
export interface DataResponse<T> {
  data: T
}

/** 一覧の成功レスポンス。next_cursor が null なら続きはない。 */
export interface CursorPage<T> {
  data: T[]
  meta: {
    limit: number
    next_cursor: string | null
  }
}

/** エラーレスポンス。details は入力エラー（validation_error）のときだけ項目別メッセージを持つ。 */
export interface ApiErrorBody {
  error: {
    code: string
    message: string
    details: Record<string, string[]> | null
  }
}

/** slug と名称だけの参照（カテゴリ・地域・場所種別）。 */
export interface Label {
  slug: string
  name: string
}

export type Category = Label

export interface MediaItem {
  url: string
  alt: string | null
  width: number | null
  height: number | null
  attribution: string | null
  license_name: string | null
  license_url: string | null
  source_url?: string | null
}

export interface Place {
  /** 公開ID（UUID） */
  id: string
  name: string
  description: string | null
  address: string | null
  location: {
    latitude: number
    longitude: number
  }
  region: Label
  types: Label[]
  /** Google の place_id。写真はこれでブラウザから問い合わせる（保存しない）。 */
  google_place_id?: string | null
  /** 保存してある写真（撮影者・ライセンスつき）。 */
  photos?: MediaItem[]
}

/** コンテンツに付く場所の参照。詳細では全項目（Place）が入る。 */
export type PlaceRef = Pick<Place, 'id' | 'name' | 'region' | 'types'>

export interface ContentSummary {
  /** 公開ID（UUID） */
  id: string
  title: string
  summary: string | null
  cover: MediaItem | null
  categories: Category[]
  regions: Label[]
  /** 関連する公開中の場所 */
  places: PlaceRef[]
  /** 最新の公開日時（UTC, ISO 8601） */
  published_at: string
}

export type ContentSection =
  | { type: 'text' | 'quote'; body: string; image: null }
  | { type: 'image'; body: string | null; image: MediaItem }

export interface ContentSource {
  type: 'url' | 'book' | 'interview' | 'other'
  title: string
  url: string | null
  citation: string | null
}

export interface ContentDetail extends ContentSummary {
  first_published_at: string | null
  available_until: string | null
  sections: ContentSection[]
  gallery: MediaItem[]
  places: Place[]
  sources: ContentSource[]
}

/** 一覧APIの共通パラメータ。category / region は slug。 */
export interface ListParams {
  q?: string
  category?: string
  region?: string
  /** 1〜50（既定 20） */
  limit?: number
  cursor?: string
}

export interface Collection {
  id: string
  title: string
  summary: string | null
  cover: MediaItem | null
  /** 先頭のコンテンツ。カバー画像がないときの絵柄に使う。 */
  lead_content: ContentSummary
}

/** ログイン中の管理者。 */
export interface AdminProfile {
  name: string
  email: string
  organization: { name: string }
  role: string
}

export interface NearbyPlace {
  distance_m: number
  place: Place
  contents: ContentSummary[]
}

export interface NearbyParams {
  latitude: number
  longitude: number
  /** 100〜5000（既定 2000） */
  radius_m?: number
  limit?: number
  category?: string
}

export type ReviewStatus = 'pending' | 'approved' | 'held' | 'rejected'
export type ReviewDecision = Exclude<ReviewStatus, 'pending'>
export type ChangeType = 'new' | 'changed' | 'removed'

/** 外部データから集めた場所の候補（管理者だけが見る）。 */
export interface PlaceCandidate {
  id: number
  dataset: string
  name: string
  kana: string | null
  address: string | null
  category: string | null
  tel: string | null
  url: string | null
  url2: string | null
  description: string | null
  location: { latitude: number; longitude: number }
  change_type: ChangeType
  review_status: ReviewStatus
  region: { name: string; slug: string } | null
  distance_m: number | null
  google_place_id: string | null
  place: { id: string; name: string } | null
  story: {
    draft: string
    notes: string | null
    sources: { title: string; url: string; license?: string }[]
    written_by: string | null
    drafted_at: string | null
  } | null
  photos: {
    thumb_url: string
    page_url: string
    width: number | null
    height: number | null
    license: string | null
    license_url: string | null
    artist: string | null
    source: string
  }[]
  first_seen_at: string
  changed_at: string
  removed_at: string | null
  reviewed_at: string | null
}

export interface CandidateSummary {
  pending: { total: number; near: number; new: number; changed: number; removed: number }
  last_run: {
    status: 'running' | 'succeeded' | 'failed'
    started_at: string
    finished_at: string | null
    fetched_count: number
    new_count: number
    changed_count: number
    removed_count: number
    error: string | null
  } | null
  last_succeeded_at: string | null
}

/** Google の place_id を結び付ける対象（公開中の場所と、紹介エリア近くの候補）。 */
export interface GoogleLinkTarget {
  kind: 'place' | 'candidate'
  id: string
  name: string
  address: string | null
  location: { latitude: number; longitude: number }
  google_place_id: string | null
}

/** 写真をつける管理画面の1件。 */
export interface PlacePhotoTarget {
  id: string
  name: string
  region: string | null
  photos: (MediaItem & { id: number })[]
}

export type ContentStatus = 'draft' | 'published' | 'archived'

/** 管理画面の記事一覧の1行。 */
export interface AdminContentRow {
  id: string
  title: string
  status: ContentStatus
  places: string[]
  paragraph_count: number
  source_count: number
  updated_at: string | null
}

export interface AdminContentSource {
  title: string
  url: string | null
}

/** 管理画面で編集する記事。 */
export interface AdminContentDetail {
  id: string
  title: string
  summary: string | null
  status: ContentStatus
  paragraphs: string[]
  sources: AdminContentSource[]
  places: { id: string; name: string }[]
  first_published_at: string | null
  last_published_at: string | null
}

export type AdminContentInput = Pick<AdminContentDetail, 'title' | 'summary' | 'status' | 'paragraphs' | 'sources'>
