import { onActivated, toValue, watch, type MaybeRefOrGetter } from 'vue'

const SITE = 'MIKKE'

export function usePageTitle(title: MaybeRefOrGetter<string | null | undefined>) {
  const apply = () => {
    const text = toValue(title)
    document.title = text ? `${text} | ${SITE}` : SITE
  }
  watch(() => toValue(title), apply, { immediate: true })
  onActivated(apply)
}
