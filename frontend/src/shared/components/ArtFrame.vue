<script setup lang="ts">
import type { MediaItem } from '@/shared/types/api'
import type { MotifKind } from '@/shared/utils/motif'

import MotifArt from './MotifArt.vue'

/** 写真があれば写真、なければ挿絵を出す枠。縦横比は使う側で決める。 */
defineProps<{ media?: MediaItem | null; motif: MotifKind }>()
</script>

<template>
  <div class="frame">
    <img v-if="media" :src="media.url" :alt="media.alt ?? ''" loading="lazy" />
    <MotifArt v-else :kind="motif" />
  </div>
</template>

<style scoped>
.frame {
  overflow: hidden;
  isolation: isolate;
}
img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
