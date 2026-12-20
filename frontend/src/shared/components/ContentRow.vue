<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

import { labelName, t } from '@/shared/i18n'
import type { ContentSummary } from '@/shared/types/api'
import { formatDistance } from '@/shared/utils/format'
import { motifForContent, regionOfContent } from '@/shared/utils/motif'

import ArtFrame from './ArtFrame.vue'

const props = defineProps<{ content: ContentSummary; distanceM?: number }>()

const region = computed(() => regionOfContent(props.content))
/** 地域全体の話では場所名を並べず、地域名だけにする。 */
const placeName = computed(() => (props.content.regions.length ? null : (props.content.places[0]?.name ?? null)))
</script>

<template>
  <RouterLink
    :to="{ name: 'content-detail', params: { id: content.id } }"
    class="row"
    :data-area="region?.slug"
  >
    <ArtFrame :media="content.cover" :motif="motifForContent(content)" class="art" />
    <div class="text">
      <p class="where">
        <span v-if="region" class="region">{{ labelName(region) }}</span>
        <span v-if="placeName" lang="ja">{{ placeName }}</span>
        <span v-if="distanceM !== undefined" class="distance">{{ formatDistance(distanceM) }}</span>
      </p>
      <h3 lang="ja">{{ content.title }}</h3>
      <p v-if="content.summary" class="summary" lang="ja">{{ content.summary }}</p>
      <ul class="categories" :aria-label="t.common.categories">
        <li v-for="category in content.categories" :key="category.slug">{{ labelName(category) }}</li>
      </ul>
    </div>
  </RouterLink>
</template>

<style scoped>
.row {
  display: grid;
  grid-template-columns: 6.5rem minmax(0, 1fr);
  gap: 1rem;
  padding: 1.1rem 0;
  text-decoration: none;
}
.art {
  aspect-ratio: 4 / 5;
}
.where {
  display: flex;
  flex-wrap: wrap;
  gap: 0 0.75rem;
  font-size: 0.8125rem;
  line-height: 1.6;
  color: var(--ink-soft);
}
.region {
  color: var(--area-text);
  font-weight: 700;
}
.distance {
  color: var(--ink);
}
h3 {
  margin: 0.1rem 0 0.3rem;
  font-size: 1.1875rem;
}
.row:hover h3 {
  text-decoration: underline;
  text-decoration-color: var(--area);
  text-decoration-thickness: 0.15em;
  text-underline-offset: 0.2em;
}
.summary {
  font-size: 0.9375rem;
  line-height: 1.65;
}
.categories {
  display: flex;
  flex-wrap: wrap;
  gap: 0 0.75rem;
  margin-top: 0.35rem;
  font-size: 0.8125rem;
  color: var(--ink-soft);
}
@media (min-width: 720px) {
  .row {
    grid-template-columns: 11rem minmax(0, 1fr);
    gap: 1.5rem;
  }
  .art {
    aspect-ratio: 4 / 3;
  }
  h3 {
    font-size: 1.375rem;
  }
}
</style>
