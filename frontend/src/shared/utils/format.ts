import { locale, t } from '@/shared/i18n'

export function formatDistance(meters: number): string {
  if (meters < 1000) return t.common.distance(`${Math.max(10, Math.round(meters / 10) * 10)}m`)
  return t.common.distance(`${(meters / 1000).toFixed(1)}km`)
}

/**
 * Googleマップで場所を開くURL（APIキー不要）。
 * 座標で検索すると店や施設の名前が出ないため、名前と地域名で検索する。
 * 番地まで付けると候補一覧になりやすいので、住所は使わない。
 * 検索語は日本語のまま、地図の表示（hl）だけ画面の言語に合わせる。
 */
export function googleMapsUrl(place: { name: string; region: { name: string } }): string {
  // 対象地域はすべて大阪市内。市外へ広げるときは、ここを見直す。
  const query = `${place.name} ${place.region.name} 大阪市`
  return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query)}&hl=${locale}`
}
