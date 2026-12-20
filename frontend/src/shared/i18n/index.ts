import type { Label } from '@/shared/types/api'

import en from './messages/en'
import ja, { type Messages } from './messages/ja'
import ko from './messages/ko'

/**
 * 画面の言語。ブラウザで最優先に設定された言語に合わせ、対応していなければ日本語にする。
 * 切り替えボタンは置かないため、開いたときに一度だけ決める。
 * 場所の名前・説明・記事の本文は日本語だけなので、表示側で lang="ja" を付ける。
 */
const dictionaries = { ja, ko, en } satisfies Record<string, Messages>

export type Locale = keyof typeof dictionaries

export function detectLocale(language: string | undefined): Locale {
  const primary = language?.toLowerCase().split('-')[0]
  return primary === 'ko' || primary === 'en' ? primary : 'ja'
}

export const locale: Locale = detectLocale(navigator.languages?.[0] ?? navigator.language)

/** 現在の言語の文言。 */
export const t: Messages = dictionaries[locale]

/** 地域・カテゴリ・場所種別の表示名。 */
export function labelName(label: Label): string {
  return t.labels[label.slug] ?? label.name
}
