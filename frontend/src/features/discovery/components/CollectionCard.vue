<script setup lang="ts">
import { computed, ref } from 'vue'

import ArtFrame from '@/shared/components/ArtFrame.vue'
import type { Collection } from '@/shared/types/api'
import { motifForContent, regionOfContent } from '@/shared/utils/motif'

import CollectionContents from './CollectionContents.vue'
import ExpandButton from './ExpandButton.vue'

const props = defineProps<{ collection: Collection }>()

const open = ref(false)
/** 一度開いたら閉じても中身を残し、開き直したときに読み直さない。 */
const opened = ref(false)
const listId = computed(() => `collection-${props.collection.id}`)

function toggle() {
  open.value = !open.value
  opened.value = true
}
</script>

<template>
  <article class="card" :data-area="regionOfContent(collection.lead_content)?.slug">
    <ArtFrame
      :media="collection.cover ?? collection.lead_content.cover"
      :motif="motifForContent(collection.lead_content)"
      class="art"
    />
    <h2 lang="ja">{{ collection.title }}</h2>
    <p v-if="collection.summary" lang="ja">{{ collection.summary }}</p>
    <ExpandButton :open="open" :controls="listId" :title="collection.title" @toggle="toggle" />
    <div v-show="open" :id="listId" class="list">
      <CollectionContents v-if="opened" :collection-id="collection.id" />
    </div>
  </article>
</template>

<style scoped>
.card {
  display: grid;
  justify-items: start;
  align-content: start;
}
.art {
  width: 100%;
  aspect-ratio: 3 / 2;
}
h2 {
  margin: 1rem 0 0.25rem;
  font-size: 1.5rem;
}
.button {
  margin-top: 0.9rem;
}
.list {
  width: 100%;
  margin-top: 0.75rem;
}
</style>
