<script setup lang="ts">
import { fetchCollections, fetchFeaturedCollection } from '@/shared/api/collections'
import LoadMore from '@/shared/components/LoadMore.vue'
import { usePagedList } from '@/shared/composables/usePagedList'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { useResource } from '@/shared/composables/useResource'
import { t } from '@/shared/i18n'
import type { Collection } from '@/shared/types/api'

import AreaIndex from '../components/AreaIndex.vue'
import CollectionCard from '../components/CollectionCard.vue'
import FeaturedCollection from '../components/FeaturedCollection.vue'

defineOptions({ name: 'DiscoveryHomePage' })

usePageTitle(null)

const { data: featured, state } = useResource(
  () => 'featured',
  (_key, signal) => fetchFeaturedCollection(signal),
)

// 最初は3件、その後は近づくたびに1件ずつ。
const { items, loading, failed, finished, loadMore } = usePagedList<Collection>((cursor, signal) =>
  fetchCollections({ limit: cursor ? 1 : 3, cursor }, signal),
)
void loadMore()
</script>

<template>
  <div>
    <FeaturedCollection v-if="featured" :collection="featured" />
    <div v-else-if="state === 'loading'" class="placeholder" />
    <h1 v-else class="visually-hidden">MIKKE</h1>

    <AreaIndex />

    <section class="collections" :aria-label="t.home.collections">
      <CollectionCard v-for="collection in items" :key="collection.id" :collection="collection" />
    </section>
    <LoadMore :loading="loading" :failed="failed" :finished="finished" @load="loadMore" />
  </div>
</template>

<style scoped>
.placeholder {
  height: clamp(24rem, 62vh, 44rem);
}
/* 特集カードは幅に合わせて1〜4列。 */
.collections {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 24rem), 1fr));
  gap: clamp(2.5rem, 1.5rem + 2.5vw, 4rem) clamp(1.5rem, 1rem + 2vw, 3rem);
  align-items: start;
  margin-top: var(--space-section);
}
</style>
