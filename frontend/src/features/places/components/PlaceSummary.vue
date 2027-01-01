<script setup lang="ts">
import { RouterLink } from 'vue-router'

import StoredPhoto from '@/shared/components/StoredPhoto.vue'
import { t } from '@/shared/i18n'
import type { Place } from '@/shared/types/api'
import { googleMapsUrl } from '@/shared/utils/format'

defineProps<{ place: Place }>()
</script>

<template>
  <div class="place" :data-area="place.region.slug">
    <StoredPhoto v-if="place.photos?.length" :photo="place.photos[0]!" :alt="place.name" class="thumb" />
    <RouterLink :to="{ name: 'place-detail', params: { id: place.id } }" class="name" lang="ja">{{ place.name }}</RouterLink>
    <p v-if="place.description" lang="ja">{{ place.description }}</p>
    <p v-if="place.address" class="address" lang="ja">{{ place.address }}</p>
    <a :href="googleMapsUrl(place)" target="_blank" rel="noopener" class="map-link">
      {{ t.common.openInGoogleMaps }}<span class="visually-hidden">{{ t.common.colon }}{{ place.name }}</span>
    </a>
  </div>
</template>

<style scoped>
.place {
  padding-left: 1rem;
  border-left: 5px solid var(--area);
}
.thumb {
  max-width: 24rem;
  margin-bottom: 0.5rem;
}
.thumb :deep(img) {
  aspect-ratio: 16 / 9;
  height: auto;
}
.name {
  font-family: var(--font-title);
  font-weight: 700;
  font-size: 1.25rem;
}
.address,
.map-link {
  font-size: 0.9375rem;
}
.address {
  color: var(--ink-soft);
}
</style>
