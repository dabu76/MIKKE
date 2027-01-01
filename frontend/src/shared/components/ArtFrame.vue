<script setup lang="ts">
import type { MediaItem } from '@/shared/types/api'
import type { MotifKind } from '@/shared/utils/motif'

import MotifArt from './MotifArt.vue'

/**
 * 写真があれば写真、なければ挿絵を出す枠。縦横比は使う側で決める。
 * 写真には撮影者・ライセンスを小さく重ねて表示する（下に別途表示する画面では credit を false に）。
 */
withDefaults(defineProps<{ media?: MediaItem | null; motif: MotifKind; credit?: boolean }>(), { credit: true })
</script>

<template>
  <div class="frame">
    <template v-if="media">
      <img :src="media.url" :alt="media.alt ?? ''" loading="lazy" />
      <span v-if="credit && (media.attribution || media.license_name)" class="credit" lang="ja">
        {{ [media.attribution, media.license_name].filter(Boolean).join(' · ') }}
      </span>
    </template>
    <MotifArt v-else :kind="motif" />
  </div>
</template>

<style scoped>
.frame {
  position: relative;
  overflow: hidden;
  isolation: isolate;
}
img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.credit {
  position: absolute;
  right: 0;
  bottom: 0;
  max-width: 100%;
  padding: 0.1rem 0.4rem;
  background: rgb(31 42 68 / 0.6);
  color: #fff;
  font-size: 0.625rem;
  line-height: 1.5;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
