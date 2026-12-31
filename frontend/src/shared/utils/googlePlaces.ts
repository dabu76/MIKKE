import { locale } from '@/shared/i18n'

import { API_KEY, hasGoogleMapsKey, loadGoogleMaps } from './googleMaps'

/**
 * Google Places（ブラウザ側）。写真などの内容は規約上保存できないため、表示のたびに問い合わせる。
 * 同じ画面の中で同じ写真を二重に取りに行かないよう、開いている間だけ結果を覚えておく。
 */

export interface GooglePhoto {
  url: string
  authors: { name: string; uri: string | null }[]
}

async function placesLibrary(): Promise<google.maps.PlacesLibrary> {
  if (!hasGoogleMapsKey) throw new Error('Google Maps API key is not set')
  await loadGoogleMaps()
  return (await google.maps.importLibrary('places')) as google.maps.PlacesLibrary
}

const photoRequests = new Map<string, Promise<GooglePhoto | null>>()

/** 写真がなかったとき、確かめやすいよう Google が返した内容を添えて投げる。 */
export class NoGooglePhotoError extends Error {
  constructor(readonly placeName: string, readonly photoCount: number) {
    super(`no-photo: ${placeName || '(名前なし)'} / photos=${photoCount}`)
    this.name = 'NoGooglePhotoError'
  }
}

/** 場所の1枚目の写真。写真がなければ NoGooglePhotoError。 */
export function fetchGooglePhoto(placeId: string, maxWidth = 960): Promise<GooglePhoto | null> {
  const key = `${placeId}:${maxWidth}`
  let request = photoRequests.get(key)
  if (!request) {
    request = (async () => {
      const { Place } = await placesLibrary()
      const place = new Place({ id: placeId, requestedLanguage: locale })
      await place.fetchFields({ fields: ['displayName', 'photos'] })
      const photo = place.photos?.[0]
      if (!photo) throw new NoGooglePhotoError(place.displayName ?? '', place.photos?.length ?? -1)
      return {
        url: photo.getURI({ maxWidth }),
        authors: photo.authorAttributions.map((author) => ({ name: author.displayName, uri: author.uri || null })),
      }
    })()
    // 失敗したものは、次に開いたとき取り直せるようにする。
    request.catch(() => photoRequests.delete(key))
    photoRequests.set(key, request)
  }
  return request
}

export interface GoogleMatch {
  placeId: string
  name: string
  distanceM: number
}

/** 名前と位置から Google の場所を探す。近い順に最大3件。 */
export async function searchGooglePlace(
  name: string,
  location: { latitude: number; longitude: number },
): Promise<GoogleMatch[]> {
  const { Place } = await placesLibrary()
  const center = { lat: location.latitude, lng: location.longitude }
  const { places } = await Place.searchByText({
    textQuery: name,
    fields: ['id', 'displayName', 'location'],
    locationBias: { center, radius: 300 },
    maxResultCount: 3,
    language: 'ja',
    region: 'jp',
  })
  return places
    .filter((place) => place.location)
    .map((place) => ({
      placeId: place.id,
      name: place.displayName ?? '',
      distanceM: Math.round(distanceM(center, { lat: place.location!.lat(), lng: place.location!.lng() })),
    }))
    .sort((a, b) => a.distanceM - b.distanceM)
}

function distanceM(a: google.maps.LatLngLiteral, b: google.maps.LatLngLiteral): number {
  const rad = Math.PI / 180
  const dLat = (b.lat - a.lat) * rad
  const dLng = (b.lng - a.lng) * rad
  const h = Math.sin(dLat / 2) ** 2 + Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin(dLng / 2) ** 2
  return 2 * 6371000 * Math.asin(Math.sqrt(h))
}

/**
 * 確認用：Places API (New) に直接問い合わせ、返ってきた内容をそのまま返す。
 * 地図ライブラリを通すと Google の返事の中身が見えないため、写真がないときの原因調べに使う。
 */
export async function inspectGooglePlace(placeId: string): Promise<string> {
  if (!API_KEY) return 'no api key'
  try {
    const response = await fetch(`https://places.googleapis.com/v1/places/${encodeURIComponent(placeId)}`, {
      headers: { 'X-Goog-Api-Key': API_KEY, 'X-Goog-FieldMask': 'displayName,photos' },
    })
    const body = await response.text()
    return `HTTP ${response.status}: ${body.replace(/\s+/g, ' ').slice(0, 300)}`
  } catch (error) {
    return `fetch failed: ${String(error)}`
  }
}

/** 確認用：Google の公式ドキュメントの例（Googleplex、写真が必ずある場所）で写真が返るか。 */
export async function inspectSamplePlace(): Promise<string> {
  const result = await inspectGooglePlace('ChIJj61dQgK6j4AR4GeTYWZsKWw')
  const photos = result.includes('"photos"')
  return `Googleplex photos=${photos ? 'yes' : 'no'} (${result.slice(0, 80)})`
}

/** 確認用：地域（regionCode）を変えると写真が返るか。法令で結果が変わることがあると公式ドキュメントにある。 */
export async function inspectRegions(placeId: string): Promise<string> {
  if (!API_KEY) return 'no api key'
  const results: string[] = []
  for (const region of ['', 'JP', 'US']) {
    const query = region ? `?regionCode=${region}` : ''
    try {
      const response = await fetch(`https://places.googleapis.com/v1/places/${encodeURIComponent(placeId)}${query}`, {
        headers: { 'X-Goog-Api-Key': API_KEY, 'X-Goog-FieldMask': 'photos' },
      })
      const body = await response.text()
      results.push(`${region || 'default'}=${response.status}/${body.includes('"photos"') ? 'photos' : 'none'}`)
    } catch (error) {
      results.push(`${region || 'default'}=error`)
    }
  }
  return `regions: ${results.join(', ')}`
}
