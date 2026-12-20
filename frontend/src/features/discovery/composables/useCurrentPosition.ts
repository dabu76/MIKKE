import { ref, shallowRef } from 'vue'

export type PositionState = 'idle' | 'locating' | 'ready' | 'denied' | 'unavailable'

/** 利用者が「現在地」を選んだときだけ呼ぶ。取得した座標は保存しない。 */
export function useCurrentPosition() {
  const state = ref<PositionState>('idle')
  const position = shallowRef<{ latitude: number; longitude: number } | null>(null)

  function locate(): Promise<boolean> {
    if (!('geolocation' in navigator)) {
      state.value = 'unavailable'
      return Promise.resolve(false)
    }
    state.value = 'locating'
    return new Promise((resolve) => {
      navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
          position.value = { latitude: coords.latitude, longitude: coords.longitude }
          state.value = 'ready'
          resolve(true)
        },
        (error) => {
          state.value = error.code === error.PERMISSION_DENIED ? 'denied' : 'unavailable'
          resolve(false)
        },
        { timeout: 10_000, maximumAge: 60_000 },
      )
    })
  }

  return { state, position, locate }
}
