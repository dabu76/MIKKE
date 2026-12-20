<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

import { t } from '@/shared/i18n'

/** 一覧の末尾に置く。画面に近づくと load を出し、失敗したら再試行ボタンを見せる。 */
const props = defineProps<{ loading: boolean; failed: boolean; finished: boolean }>()
const emit = defineEmits<{ load: [] }>()

const marker = ref<HTMLElement | null>(null)
let observer: IntersectionObserver | undefined
let visible = false

function request() {
  if (visible && !props.loading && !props.failed && !props.finished) emit('load')
}

onMounted(() => {
  observer = new IntersectionObserver(
    ([entry]) => {
      visible = entry?.isIntersecting ?? false
      request()
    },
    { rootMargin: '240px 0px' },
  )
  if (marker.value) observer.observe(marker.value)
})
onBeforeUnmount(() => observer?.disconnect())

// 読み込んでもまだ末尾が見えているときは続けて読み込む。描画後の位置で判定し直す。
watch(
  () => props.loading,
  (loading) => {
    if (loading || !marker.value) return
    observer?.unobserve(marker.value)
    visible = false
    observer?.observe(marker.value)
  },
  { flush: 'post' },
)
</script>

<template>
  <div ref="marker" class="load-more" role="status">
    <p v-if="loading" class="loading">{{ t.common.loading }}</p>
    <template v-else-if="failed">
      <p>{{ t.common.loadFailed }}{{ t.common.period }}{{ t.common.checkConnection }}</p>
      <button type="button" class="button" @click="emit('load')">{{ t.common.reload }}</button>
    </template>
  </div>
</template>

<style scoped>
.load-more {
  min-height: 1px;
  text-align: center;
}
.load-more > * {
  margin: 1rem auto;
}
.loading {
  color: var(--ink-soft);
}
</style>
