<script setup lang="ts">
import { computed, onActivated, onDeactivated, ref, shallowRef, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import { fetchCategories } from '@/shared/api/categories'
import { fetchContents } from '@/shared/api/contents'
import { fetchNearby, fetchRegions } from '@/shared/api/discovery'
import { fetchPlaces } from '@/shared/api/places'
import ContentRow from '@/shared/components/ContentRow.vue'
import LoadMore from '@/shared/components/LoadMore.vue'
import PlaceMap from '@/shared/components/PlaceMap.vue'
import StoredPhoto from '@/shared/components/StoredPhoto.vue'
import { usePagedList } from '@/shared/composables/usePagedList'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { labelName, t } from '@/shared/i18n'
import type { Category, ContentSummary, Label, NearbyPlace, Place } from '@/shared/types/api'
import { formatDistance, googleMapsUrl } from '@/shared/utils/format'

import { useCurrentPosition } from '../composables/useCurrentPosition'

defineOptions({ name: 'ExplorePage' })
usePageTitle(t.explore.title)

const route = useRoute()
const router = useRouter()

const regions = shallowRef<Label[]>([])
const categories = shallowRef<Category[]>([])
void fetchRegions().then((value) => (regions.value = value), () => undefined)
void fetchCategories().then((value) => (categories.value = value), () => undefined)

// 絞り込みの状態はURLに持つ（共有・再読み込み・「戻る」で同じ結果になる）。座標は載せない。
const text = (value: unknown) => (typeof value === 'string' && value ? value : undefined)
const filters = computed(() => ({
  q: text(route.query.q)?.slice(0, 100),
  region: text(route.query.region),
  category: text(route.query.category),
  near: route.query.near === '1',
}))
const view = computed(() => (route.query.view === 'map' ? 'map' : 'list'))

function update(changes: Record<string, string | undefined>) {
  const query = { ...route.query, ...changes }
  for (const key of Object.keys(query)) if (!query[key]) delete query[key]
  void router.replace({ query })
}

const keyword = ref(filters.value.q ?? '')
const search = () => update({ q: keyword.value.trim() || undefined, near: undefined })

const { state: positionState, position, locate } = useCurrentPosition()

const list = usePagedList<ContentSummary>((cursor, signal) => {
  const { q, region, category } = filters.value
  return fetchContents({ q, region, category, limit: 10, cursor }, signal)
})

const places = shallowRef<Place[]>([])
const nearby = shallowRef<NearbyPlace[]>([])
const sideState = ref<'idle' | 'loading' | 'failed'>('idle')
const selectedId = ref<string | null>(null)
let request = 0

/** 同じコンテンツが複数の場所に付いていても、いちばん近い場所で1回だけ出す。 */
const nearbyContents = computed(() => {
  const seen = new Set<string>()
  return nearby.value.flatMap(({ contents, distance_m }) =>
    contents
      .filter((content) => !seen.has(content.id) && seen.add(content.id))
      .map((content) => ({ content, distance_m })),
  )
})
const mapPlaces = computed(() => (filters.value.near ? nearby.value.map((item) => item.place) : places.value))
const distances = computed(() => new Map(nearby.value.map((item) => [item.place.id, item.distance_m])))

async function load() {
  const id = ++request
  const { q, region, category, near } = filters.value
  selectedId.value = null
  sideState.value = 'loading'
  try {
    if (near) {
      if (!position.value && !(await locate())) {
        if (id === request) sideState.value = 'idle'
        return
      }
      if (id !== request || !position.value) return
      const result = await fetchNearby({ ...position.value, category, limit: 50 })
      if (id !== request) return
      nearby.value = result
    } else {
      void list.reset()
      const result = await fetchPlaces({ q, region, category, limit: 50 })
      if (id !== request) return
      places.value = result.data
    }
    sideState.value = 'idle'
  } catch {
    if (id === request) sideState.value = 'failed'
  }
}

// KeepAliveで残っている間は、ほかの画面のURL変化に反応しない。戻ったときは条件が同じなら読み直さない。
let active = true
let loadedKey: string | undefined
function sync() {
  const key = JSON.stringify(filters.value)
  if (!active || route.name !== 'explore' || key === loadedKey) return
  loadedKey = key
  keyword.value = filters.value.q ?? ''
  void load()
}
watch(filters, sync, { immediate: true })
onActivated(() => {
  active = true
  sync()
})
onDeactivated(() => (active = false))

const toggle = (current: string | undefined, slug: string) => (current === slug ? undefined : slug)
</script>

<template>
  <div class="explore">
    <h1>{{ t.explore.title }}</h1>

    <form role="search" class="search" @submit.prevent="search">
      <label class="visually-hidden" for="keyword">{{ t.explore.keyword }}</label>
      <input id="keyword" v-model="keyword" type="search" maxlength="100" :placeholder="t.explore.placeholder" />
      <button type="submit" class="button solid">{{ t.explore.submit }}</button>
    </form>

    <div class="filters">
      <div role="group" :aria-label="t.explore.areas">
        <button
          type="button"
          class="chip"
          :aria-pressed="filters.near"
          @click="update({ near: filters.near ? undefined : '1', region: undefined, q: undefined })"
        >
          {{ t.explore.nearMe }}
        </button>
        <button
          v-for="region in regions"
          :key="region.slug"
          type="button"
          class="chip area"
          :data-area="region.slug"
          :aria-pressed="filters.region === region.slug"
          @click="update({ region: toggle(filters.region, region.slug), near: undefined })"
        >
          {{ labelName(region) }}
        </button>
      </div>
      <div role="group" :aria-label="t.common.categories">
        <button
          v-for="category in categories"
          :key="category.slug"
          type="button"
          class="chip"
          :aria-pressed="filters.category === category.slug"
          @click="update({ category: toggle(filters.category, category.slug) })"
        >
          {{ labelName(category) }}
        </button>
      </div>
    </div>

    <div class="switch" role="group" :aria-label="t.explore.view">
      <button type="button" :aria-pressed="view === 'list'" @click="update({ view: undefined })">{{ t.explore.list }}</button>
      <button type="button" :aria-pressed="view === 'map'" @click="update({ view: 'map' })">{{ t.explore.map }}</button>
    </div>

    <div v-if="filters.near && (positionState === 'denied' || positionState === 'unavailable')" class="notice" role="status">
      <p v-if="positionState === 'denied'">
        {{ t.explore.positionDenied }}
      </p>
      <p v-else>{{ t.explore.positionUnavailable }}</p>
      <button type="button" class="button" @click="load">{{ t.common.retry }}</button>
    </div>
    <p v-else-if="filters.near && sideState === 'loading'" class="notice" role="status">{{ t.explore.searchingNearby }}</p>
    <div v-else-if="(filters.near || view === 'map') && sideState === 'failed'" class="notice" role="status">
      <p>{{ t.common.loadFailed }}{{ t.common.period }}{{ t.common.checkConnection }}</p>
      <button type="button" class="button" @click="load">{{ t.common.reload }}</button>
    </div>
    <p v-else-if="filters.near && !nearby.length" class="notice" role="status">
      {{ t.explore.nothingNearby }}
    </p>

    <div v-else-if="view === 'map'" class="map-view">
      <PlaceMap
        :places="mapPlaces"
        :selected-id="selectedId"
        :origin="filters.near ? position : null"
        class="map"
        @select="selectedId = $event"
      />
      <p v-if="!mapPlaces.length && sideState === 'idle'" class="notice">{{ t.explore.noPlaces }}</p>
      <ul class="place-list">
        <li
          v-for="place in mapPlaces"
          :key="place.id"
          :data-area="place.region.slug"
          :class="{ selected: place.id === selectedId }"
        >
          <StoredPhoto v-if="place.photos?.length" :photo="place.photos[0]!" :alt="place.name" class="place-thumb" />
          <RouterLink :to="{ name: 'place-detail', params: { id: place.id } }" class="place-name" lang="ja">{{ place.name }}</RouterLink>
          <p>
            <span class="region">{{ labelName(place.region) }}</span>
            <span v-if="filters.near && distances.has(place.id)">{{ formatDistance(distances.get(place.id)!) }}</span>
            <a :href="googleMapsUrl(place)" target="_blank" rel="noopener">
              {{ t.common.openInGoogleMaps }}<span class="visually-hidden">{{ t.common.colon }}{{ place.name }}</span>
            </a>
          </p>
        </li>
      </ul>
    </div>

    <ul v-else-if="filters.near" class="rows row-grid">
      <li v-for="item in nearbyContents" :key="item.content.id">
        <ContentRow :content="item.content" :distance-m="item.distance_m" />
      </li>
    </ul>

    <template v-else>
      <ul class="rows row-grid">
        <li v-for="content in list.items.value" :key="content.id"><ContentRow :content="content" /></li>
      </ul>
      <p v-if="list.isEmpty.value" class="notice" role="status">
        {{ t.explore.noContents }}
      </p>
      <LoadMore
        :loading="list.loading.value"
        :failed="list.failed.value"
        :finished="list.finished.value"
        @load="list.loadMore"
      />
    </template>
  </div>
</template>

<style scoped>
.explore {
  padding-top: 1rem;
}
h1 {
  font-size: 2.5rem;
}
.search {
  display: flex;
  max-width: min(100%, 40rem);
  margin-top: 0.75rem;
}
.search input {
  flex: 1;
  min-width: 0;
  padding: 0.4rem 0.9rem;
  border: 1.5px solid var(--ink);
  border-right: 0;
  border-radius: 0;
  background: var(--paper-light);
}
.filters {
  display: grid;
  gap: 0.6rem;
  margin-top: 1.25rem;
}
.filters > div {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.chip {
  min-height: 2.5rem;
  padding: 0.2rem 0.9rem;
  border: 1.5px solid var(--rule);
  background: var(--paper-light);
  font-size: 0.9375rem;
}
.chip:hover {
  border-color: var(--ink);
}
.chip.area {
  border-bottom: 5px solid var(--area);
  font-weight: 700;
}
.chip[aria-pressed='true'] {
  border-color: var(--ink);
  background: var(--ink);
  color: var(--paper-light);
}
.chip.area[aria-pressed='true'] {
  border-bottom-color: var(--area);
}
.switch {
  display: flex;
  gap: 1.5rem;
  margin-top: 1.75rem;
  border-bottom: 1.5px solid var(--ink);
}
.switch button {
  min-height: 2.75rem;
  padding: 0;
  border: 0;
  border-bottom: 4px solid transparent;
  background: none;
  color: var(--ink-soft);
}
.switch button[aria-pressed='true'] {
  border-bottom-color: var(--ink);
  color: var(--ink);
  font-weight: 700;
}
.place-list li + li {
  border-top: 1px solid var(--rule);
}
.notice {
  display: grid;
  justify-items: start;
  gap: 0.9rem;
  padding: 2rem 0;
}
.map-view {
  margin-top: 1rem;
}
.map {
  height: 55vh;
  min-height: 18rem;
}
.place-list li {
  padding: 0.75rem 0 0.75rem 0.9rem;
  border-left: 5px solid transparent;
}
.place-list li.selected {
  border-left-color: var(--area);
  background: var(--paper-light);
}
.place-thumb {
  margin-bottom: 0.4rem;
}
.place-thumb :deep(img) {
  aspect-ratio: 16 / 9;
  height: auto;
}
.place-name {
  font-family: var(--font-title);
  font-weight: 700;
  font-size: 1.125rem;
}
.place-list p {
  display: flex;
  flex-wrap: wrap;
  gap: 0 1rem;
  font-size: 0.875rem;
}
.region {
  color: var(--area-text);
  font-weight: 700;
}
@media (min-width: 900px) {
  .map-view {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 22rem;
    gap: 2rem;
  }
  .map {
    position: sticky;
    top: 1rem;
    height: calc(100vh - 2rem);
  }
}
</style>
