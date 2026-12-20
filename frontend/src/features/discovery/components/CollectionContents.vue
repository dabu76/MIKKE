<script setup lang="ts">
import { onMounted } from 'vue'

import { fetchCollectionContents } from '@/shared/api/collections'
import ContentRow from '@/shared/components/ContentRow.vue'
import LoadMore from '@/shared/components/LoadMore.vue'
import { usePagedList } from '@/shared/composables/usePagedList'
import type { ContentSummary } from '@/shared/types/api'

const props = defineProps<{ collectionId: string }>()

const { items, loading, failed, finished, loadMore } = usePagedList<ContentSummary>((cursor, signal) =>
  fetchCollectionContents(props.collectionId, { limit: 5, cursor }, signal),
)
onMounted(loadMore)
</script>

<template>
  <div>
    <ul class="contents">
      <li v-for="content in items" :key="content.id"><ContentRow :content="content" /></li>
    </ul>
    <LoadMore :loading="loading" :failed="failed" :finished="finished" @load="loadMore" />
  </div>
</template>

<style scoped>
.contents li + li {
  border-top: 1px solid var(--rule);
}
</style>
