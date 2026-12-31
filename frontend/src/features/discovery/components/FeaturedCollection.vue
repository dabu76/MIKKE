<script setup lang="ts">
import { computed, onMounted, ref, shallowRef } from 'vue'

import { fetchCollectionContents } from '@/shared/api/collections'
import ArtFrame from '@/shared/components/ArtFrame.vue'
import type { Collection, ContentSummary } from '@/shared/types/api'
import { motifForContent, regionOfContent } from '@/shared/utils/motif'

import CollectionContents from './CollectionContents.vue'
import ExpandButton from './ExpandButton.vue'

const props = defineProps<{ collection: Collection }>()

const open = ref(false)
const opened = ref(false)
const listId = computed(() => `collection-${props.collection.id}`)

const contents = shallowRef<ContentSummary[]>([props.collection.lead_content])

/** 写真がないときの絵。特集に登場する地域を1面ずつ、折り本のように並べる。 */
const panels = computed(() => {
  const byRegion = new Map<string | undefined, ContentSummary[]>()
  for (const content of contents.value) {
    const slug = regionOfContent(content)?.slug
    byRegion.set(slug, [...(byRegion.get(slug) ?? []), content])
  }
  const groups = [...byRegion.values()].slice(0, 4)

  // できるだけ同じ絵が並ばない組み合わせを選ぶ（最大4地域なので総当たりで足りる）。
  let best: ContentSummary[] = []
  let bestKinds = 0
  const choose = (index: number, picked: ContentSummary[]) => {
    if (index === groups.length) {
      const kinds = new Set(picked.map(motifForContent)).size
      if (kinds > bestKinds) {
        best = picked
        bestKinds = kinds
      }
      return
    }
    for (const content of groups[index] ?? []) choose(index + 1, [...picked, content])
  }
  choose(0, [])
  return best
})

onMounted(async () => {
  if (props.collection.cover) return
  try {
    contents.value = (await fetchCollectionContents(props.collection.id, { limit: 12 })).data
  } catch {
    // 絵が1面になるだけなので、エラーは出さない。
  }
})

function toggle() {
  open.value = !open.value
  opened.value = true
}
</script>

<template>
  <article class="featured">
    <div class="spread">
      <ArtFrame
        v-if="collection.cover"
        :media="collection.cover"
        :motif="motifForContent(collection.lead_content)"
        class="panels"
      />
      <div v-else class="panels">
        <ArtFrame
          v-for="content in panels"
          :key="content.id"
          :motif="motifForContent(content)"
          :data-area="regionOfContent(content)?.slug"
        />
      </div>
      <h1 lang="ja">{{ collection.title }}</h1>
    </div>
    <div class="lead">
      <p v-if="collection.summary" lang="ja">{{ collection.summary }}</p>
      <ExpandButton :open="open" :controls="listId" :title="collection.title" @toggle="toggle" />
    </div>
    <div v-show="open" :id="listId" class="list">
      <CollectionContents v-if="opened" :collection-id="collection.id" />
    </div>
  </article>
</template>

<style scoped>
.spread {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  height: clamp(24rem, 62vh, 44rem);
  margin-right: calc(var(--gutter) * -1);
  margin-left: calc(var(--gutter) * -1);
}
.panels {
  display: flex;
  min-width: 0;
}
.panels > * {
  flex: 1;
  min-width: 0;
}
h1 {
  writing-mode: vertical-rl;
  padding: 1.25rem 0.75rem;
  font-size: clamp(2rem, 1rem + 4.2vw, 5rem);
  line-height: 1.35;
  letter-spacing: 0.06em;
  max-height: 100%;
}
.lead {
  display: grid;
  justify-items: start;
  gap: 0.9rem;
  margin-top: 1.25rem;
}
.lead p {
  max-width: 38em;
  font-size: clamp(1.0625rem, 1rem + 0.3vw, 1.25rem);
}
.list {
  margin-top: 1rem;
}
@media (min-width: 800px) {
  .spread {
    margin-inline: 0;
  }
  h1 {
    padding: 0 0 0 clamp(1.5rem, 3vw, 3.5rem);
  }
  .lead {
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
  }
}
</style>
