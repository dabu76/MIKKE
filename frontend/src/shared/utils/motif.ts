import type { ContentSummary, Label } from '@/shared/types/api'

export type MotifKind =
  | 'temple'
  | 'shrine'
  | 'shopping-street'
  | 'market'
  | 'theater'
  | 'department-store'
  | 'library'
  | 'shop'
  | 'historic-building'
  | 'tree'
  | 'canal'
  | 'district'

const BY_PLACE_TYPE: Record<string, MotifKind> = {
  temple: 'temple',
  shrine: 'shrine',
  'shopping-street': 'shopping-street',
  market: 'market',
  theater: 'theater',
  'department-store': 'department-store',
  library: 'library',
  shop: 'shop',
  'historic-building': 'historic-building',
}

/** 種別を複数持つ場所は、より特徴的なほうの絵にする。 */
const PRIORITY = ['market', 'historic-building']

/** 地域全体を扱うコンテンツの絵。 */
const BY_REGION: Record<string, MotifKind> = {
  namba: 'temple',
  shinsaibashi: 'canal',
  horie: 'canal',
  karahori: 'historic-building',
}

export function motifForTypes(types: Label[]): MotifKind {
  const slugs = types.map((type) => type.slug)
  const slug = PRIORITY.find((candidate) => slugs.includes(candidate)) ?? slugs[0]
  return (slug && BY_PLACE_TYPE[slug]) || 'district'
}

export function motifForContent(content: ContentSummary): MotifKind {
  const region = content.regions[0]
  if (region) return BY_REGION[region.slug] ?? 'canal'
  if (content.categories.some((category) => category.slug === 'nature')) return 'tree'
  return motifForTypes(content.places[0]?.types ?? [])
}

/** 色分けに使う地域。 */
export function regionOfContent(content: ContentSummary): Label | null {
  return content.regions[0] ?? content.places[0]?.region ?? null
}
