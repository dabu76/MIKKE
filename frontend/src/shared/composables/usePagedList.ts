import { computed, ref, shallowRef } from 'vue'

import type { CursorPage } from '@/shared/types/api'

type Fetcher<T> = (cursor: string | undefined, signal: AbortSignal) => Promise<CursorPage<T>>

/** カーソル方式の一覧を少しずつ読み込む。失敗しても読み込み済みの分は残り、loadMore で再試行できる。 */
export function usePagedList<T extends { id: string }>(fetcher: Fetcher<T>) {
  const items = shallowRef<T[]>([])
  const cursor = ref<string | null | undefined>(undefined)
  const loading = ref(false)
  const failed = ref(false)
  let controller = new AbortController()

  const finished = computed(() => cursor.value === null)
  const isEmpty = computed(() => finished.value && items.value.length === 0)

  async function loadMore(): Promise<void> {
    if (loading.value || finished.value) return
    const { signal } = controller
    loading.value = true
    failed.value = false
    try {
      const page = await fetcher(cursor.value ?? undefined, signal)
      if (signal.aborted) return
      const known = new Set(items.value.map((item) => item.id))
      items.value = [...items.value, ...page.data.filter((item) => !known.has(item.id))]
      cursor.value = page.meta.next_cursor
    } catch {
      if (!signal.aborted) failed.value = true
    } finally {
      if (!signal.aborted) loading.value = false
    }
  }

  /** 条件が変わったときに、進行中の通信を止めて最初から読み直す。 */
  function reset(): Promise<void> {
    controller.abort()
    controller = new AbortController()
    items.value = []
    cursor.value = undefined
    loading.value = false
    failed.value = false
    return loadMore()
  }

  return { items, loading, failed, finished, isEmpty, loadMore, reset }
}
