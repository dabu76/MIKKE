import { onMounted, onScopeDispose, ref } from 'vue'

import { fetchHealth } from '@/shared/api/health'
import type { HealthResponse } from '@/shared/types/api'

export type ApiHealthState = 'loading' | 'ok' | 'degraded' | 'unreachable'

export function useApiHealth() {
  const state = ref<ApiHealthState>('loading')
  const detail = ref<HealthResponse | null>(null)
  const controller = new AbortController()

  onMounted(async () => {
    try {
      const result = await fetchHealth(controller.signal)
      detail.value = result
      state.value = result.status === 'ok' ? 'ok' : 'degraded'
    } catch {
      if (!controller.signal.aborted) state.value = 'unreachable'
    }
  })

  onScopeDispose(() => controller.abort())

  return { state, detail }
}
