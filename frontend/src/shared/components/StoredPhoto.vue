<script setup lang="ts">
import { t } from '@/shared/i18n'
import type { MediaItem } from '@/shared/types/api'

/** 保存してある写真。撮影者・ライセンス・出典を必ず添える。 */
defineProps<{ photo: MediaItem; alt: string }>()
</script>

<template>
  <figure class="stored-photo">
    <img
      :src="photo.url"
      :alt="photo.alt ?? alt"
      :width="photo.width ?? undefined"
      :height="photo.height ?? undefined"
      loading="lazy"
    />
    <figcaption v-if="photo.attribution || photo.license_name">
      {{ t.photo.by }} <span lang="ja">{{ photo.attribution }}</span>
      <template v-if="photo.license_name">
        ·
        <a v-if="photo.license_url" :href="photo.license_url" target="_blank" rel="noopener noreferrer">{{ photo.license_name }}</a>
        <span v-else>{{ photo.license_name }}</span>
      </template>
      <template v-if="photo.source_url">
        · <a :href="photo.source_url" target="_blank" rel="noopener noreferrer">{{ t.photo.source }}</a>
      </template>
    </figcaption>
  </figure>
</template>

<style scoped>
.stored-photo {
  margin: 0;
}
img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
figcaption {
  margin-top: 0.25rem;
  font-size: 0.75rem;
  color: var(--ink-soft);
  overflow-wrap: anywhere;
}
</style>
