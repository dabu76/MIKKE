import { onScopeDispose, ref, shallowRef, watch, type WatchSource } from 'vue'

import { ApiError } from '@/shared/api/client'

export type ResourceState = 'loading' | 'ready' | 'not-found' | 'failed'

/** 1件を取得して表示する画面用。source が変わると取り直す。 */
export function useResource<K, T>(source: WatchSource<K>, fetcher: (key: K, signal: AbortSignal) => Promise<T>) {
  const data = shallowRef<T | null>(null)
  const state = ref<ResourceState>('loading')
  let controller: AbortController | undefined
  let current: K

  async function load(key: K): Promise<void> {
    controller?.abort()
    controller = new AbortController()
    const { signal } = controller
    current = key
    data.value = null
    state.value = 'loading'
    try {
      const result = await fetcher(key, signal)
      if (signal.aborted) return
      data.value = result
      state.value = 'ready'
    } catch (error) {
      if (signal.aborted) return
      state.value = error instanceof ApiError && error.status === 404 ? 'not-found' : 'failed'
    }
  }

  watch(source, (key) => void load(key), { immediate: true })
  onScopeDispose(() => controller?.abort())

  return { data, state, retry: () => load(current) }
}
