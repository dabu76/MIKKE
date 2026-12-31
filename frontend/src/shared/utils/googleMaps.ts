import { locale } from '@/shared/i18n'

/**
 * Google Maps JavaScript API の読み込み。キーは frontend/.env.local に書く（Git管理外）。
 * ブラウザに渡る値なので、Google Cloud側で「HTTPリファラー」と「Maps JavaScript API」「Places API (New)」に制限すること。
 */
export const API_KEY: string | undefined = import.meta.env.VITE_GOOGLE_MAPS_API_KEY || undefined

/** マーカー表示に必要な地図ID。未設定時はGoogleが用意するテスト用IDを使う。 */
export const GOOGLE_MAP_ID: string = import.meta.env.VITE_GOOGLE_MAPS_MAP_ID || 'DEMO_MAP_ID'

export const hasGoogleMapsKey = API_KEY !== undefined

declare global {
  interface Window {
    gm_authFailure?: () => void
    __mikkeMapsReady?: () => void
  }
}

let pending: Promise<void> | undefined
const authFailureListeners = new Set<() => void>()

/** キーが無効・制限違反のとき、Googleは読み込み後にこの関数で知らせる。 */
export function onGoogleMapsAuthFailure(listener: () => void): () => void {
  authFailureListeners.add(listener)
  return () => authFailureListeners.delete(listener)
}

export function loadGoogleMaps(): Promise<void> {
  if (!API_KEY) return Promise.reject(new Error('Google Maps API key is not set'))

  pending ??= new Promise<void>((resolve, reject) => {
    window.__mikkeMapsReady = () => resolve()
    window.gm_authFailure = () => authFailureListeners.forEach((listener) => listener())

    const script = document.createElement('script')
    const params = new URLSearchParams({
      key: API_KEY,
      v: 'weekly',
      language: locale,
      region: 'JP',
      libraries: 'marker,places',
      loading: 'async',
      callback: '__mikkeMapsReady',
    })
    script.src = `https://maps.googleapis.com/maps/api/js?${params}`
    script.async = true
    script.onerror = () => {
      script.remove()
      pending = undefined
      reject(new Error('Google Maps could not be loaded'))
    }
    document.head.append(script)
  })

  return pending
}
