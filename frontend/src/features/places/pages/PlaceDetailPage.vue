<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'

import { fetchPlace, fetchPlaceContents } from '@/shared/api/places'
import ArtFrame from '@/shared/components/ArtFrame.vue'
import ContentRow from '@/shared/components/ContentRow.vue'
import GooglePlacePhoto from '@/shared/components/GooglePlacePhoto.vue'
import StoredPhoto from '@/shared/components/StoredPhoto.vue'
import LoadMore from '@/shared/components/LoadMore.vue'
import PageState from '@/shared/components/PageState.vue'
import PlaceMap from '@/shared/components/PlaceMap.vue'
import { usePagedList } from '@/shared/composables/usePagedList'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { useResource } from '@/shared/composables/useResource'
import { labelName, t } from '@/shared/i18n'
import type { ContentSummary } from '@/shared/types/api'
import { googleMapsUrl } from '@/shared/utils/format'
import { hasGoogleMapsKey } from '@/shared/utils/googleMaps'
import { motifForTypes } from '@/shared/utils/motif'

const props = defineProps<{ id: string }>()

const { data: place, state, retry } = useResource(() => props.id, fetchPlace)
usePageTitle(() => place.value?.name)
const mapPlaces = computed(() => (place.value ? [place.value] : []))
// 写真がない場所は、これまでどおり種類に合わせた絵を出す。
const photoUnavailable = ref(false)
watch(() => props.id, () => (photoUnavailable.value = false))

const { items, loading, failed, finished, loadMore, reset } = usePagedList<ContentSummary>((cursor, signal) =>
  fetchPlaceContents(props.id, { limit: 10, cursor }, signal),
)
watch(() => props.id, reset, { immediate: true })
</script>

<template>
  <PageState v-if="state !== 'ready' || !place" :state="state === 'ready' ? 'loading' : state" subject="place" @retry="retry" />
  <article v-else :data-area="place.region.slug">
    <div class="top">
      <!-- 1. 保存してある写真 → 2. Google の写真（保存しない）→ 3. 種類に合わせた絵 -->
      <StoredPhoto v-if="place.photos?.length" :photo="place.photos[0]!" :alt="place.name" class="art photo" />
      <GooglePlacePhoto
        v-else-if="place.google_place_id && hasGoogleMapsKey && !photoUnavailable"
        :place-id="place.google_place_id"
        :alt="place.name"
        class="art photo"
        @unavailable="photoUnavailable = true"
      />
      <ArtFrame v-else :motif="motifForTypes(place.types)" class="art" />
      <header>
        <RouterLink :to="{ name: 'explore', query: { region: place.region.slug } }" class="region">{{ labelName(place.region) }}</RouterLink>
        <h1 lang="ja">{{ place.name }}</h1>
        <p v-if="place.description" class="description" lang="ja">{{ place.description }}</p>
        <dl>
          <template v-if="place.types.length">
            <dt>{{ t.place.types }}</dt>
            <dd>{{ place.types.map(labelName).join(t.common.listSeparator) }}</dd>
          </template>
          <template v-if="place.address">
            <dt>{{ t.place.address }}</dt>
            <dd lang="ja">{{ place.address }}</dd>
          </template>
        </dl>
        <a :href="googleMapsUrl(place)" target="_blank" rel="noopener" class="button">{{ t.common.openInGoogleMaps }}</a>
        <p class="caution">{{ t.place.caution }}</p>
      </header>
    </div>

    <PlaceMap v-if="hasGoogleMapsKey" :places="mapPlaces" class="map" />

    <section aria-labelledby="stories-heading">
      <h2 id="stories-heading">{{ t.place.stories }}</h2>
      <ul class="row-grid">
        <li v-for="content in items" :key="content.id"><ContentRow :content="content" /></li>
      </ul>
      <LoadMore :loading="loading" :failed="failed" :finished="finished" @load="loadMore" />
    </section>
  </article>
</template>

<style scoped>
.art {
  aspect-ratio: 4 / 3;
  margin-inline: calc(var(--gutter) * -1);
}
.photo :deep(img) {
  aspect-ratio: 4 / 3;
  height: auto;
}
.photo :deep(figcaption) {
  padding-inline: var(--gutter);
}
header {
  margin-top: 1.25rem;
}
.region {
  color: var(--area-text);
  font-weight: 700;
}
h1 {
  margin-top: 0.25rem;
  font-size: 2rem;
}
.description {
  margin-top: 0.5rem;
  font-size: 1.0625rem;
}
dl {
  display: grid;
  grid-template-columns: minmax(3.5rem, max-content) minmax(0, 1fr);
  gap: 0.35rem 0.5rem;
  margin: 1.25rem 0;
}
dt {
  color: var(--ink-soft);
}
dd {
  margin: 0;
}
.caution {
  margin-top: 0.75rem;
  font-size: 0.875rem;
  color: var(--ink-soft);
}
.map {
  height: clamp(18rem, 40vh, 32rem);
  margin-top: var(--space-section);
}
section {
  margin-top: var(--space-section);
}
h2 {
  font-size: 1.5rem;
}

@media (min-width: 800px) {
  .top {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(18rem, 1fr);
    gap: 3rem;
    align-items: center;
  }
  .art {
    margin-inline: 0;
  }
  header {
    margin-top: 0;
  }
  h1 {
    font-size: 2.75rem;
  }
}
</style>
