<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

import PlaceSummary from '@/features/places/components/PlaceSummary.vue'
import { fetchContent } from '@/shared/api/contents'
import ArtFrame from '@/shared/components/ArtFrame.vue'
import PageState from '@/shared/components/PageState.vue'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { useResource } from '@/shared/composables/useResource'
import { labelName, t } from '@/shared/i18n'
import type { MediaItem } from '@/shared/types/api'
import { motifForContent, regionOfContent } from '@/shared/utils/motif'

const props = defineProps<{ id: string }>()

const { data: content, state, retry } = useResource(() => props.id, fetchContent)
usePageTitle(() => content.value?.title)

const region = computed(() => (content.value ? regionOfContent(content.value) : null))
const credit = (media: MediaItem) => [media.attribution, media.license_name].filter(Boolean).join(t.common.listSeparator)
</script>

<template>
  <PageState v-if="state !== 'ready' || !content" :state="state === 'ready' ? 'loading' : state" subject="content" @retry="retry" />
  <article v-else :data-area="region?.slug">
    <div class="visual">
      <ArtFrame :media="content.cover" :motif="motifForContent(content)" class="hero" />
      <p v-if="content.cover && credit(content.cover)" class="credit" lang="ja">{{ credit(content.cover) }}</p>
    </div>

    <header>
      <RouterLink v-if="region" :to="{ name: 'explore', query: { region: region.slug } }" class="region">{{ labelName(region) }}</RouterLink>
      <h1 lang="ja">{{ content.title }}</h1>
      <p v-if="content.summary" class="summary" lang="ja">{{ content.summary }}</p>
      <ul class="categories" :aria-label="t.common.categories">
        <li v-for="category in content.categories" :key="category.slug">
          <RouterLink :to="{ name: 'explore', query: { category: category.slug } }">{{ labelName(category) }}</RouterLink>
        </li>
      </ul>
    </header>

    <div class="body" lang="ja">
      <template v-for="(section, index) in content.sections" :key="index">
        <figure v-if="section.type === 'image'">
          <img :src="section.image.url" :alt="section.image.alt ?? ''" loading="lazy" />
          <figcaption v-if="section.body || credit(section.image)">
            {{ section.body }} <span class="credit">{{ credit(section.image) }}</span>
          </figcaption>
        </figure>
        <blockquote v-else-if="section.type === 'quote'">{{ section.body }}</blockquote>
        <p v-else>{{ section.body }}</p>
      </template>
    </div>

    <section v-if="content.places.length" class="places" aria-labelledby="places-heading">
      <h2 id="places-heading">{{ t.content.visit }}</h2>
      <ul>
        <li v-for="place in content.places" :key="place.id"><PlaceSummary :place="place" /></li>
      </ul>
      <p class="caution">{{ t.content.caution }}</p>
    </section>

    <section v-if="content.sources.length" class="sources" aria-labelledby="sources-heading">
      <h2 id="sources-heading">{{ t.content.sources }}</h2>
      <ul lang="ja">
        <li v-for="(source, index) in content.sources" :key="index">
          <a v-if="source.url" :href="source.url" target="_blank" rel="noopener">{{ source.title }}</a>
          <template v-else>{{ source.title }}</template>
          <span v-if="source.citation"> {{ source.citation }}</span>
        </li>
      </ul>
    </section>
  </article>
</template>

<style scoped>
.hero {
  height: clamp(16rem, 48vh, 28rem);
  margin-inline: calc(var(--gutter) * -1);
}
header,
.body,
.places,
.sources {
  max-width: var(--reading-width);
  margin-inline: auto;
}
header {
  margin-top: 1.5rem;
}
.region {
  color: var(--area-text);
  font-weight: 700;
}
h1 {
  margin-top: 0.25rem;
  font-size: clamp(1.875rem, 1.3rem + 2.4vw, 3.25rem);
}
.summary {
  margin-top: 0.75rem;
  font-size: 1.125rem;
}
.categories {
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem 1rem;
  margin-top: 0.75rem;
  font-size: 0.9375rem;
}
.body {
  margin-top: 2.5rem;
}
.visual .credit {
  max-width: var(--reading-width);
  margin-inline: auto;
}
.body > * + * {
  margin-top: 1.5rem;
}
.body p {
  font-size: 1.0625rem;
  line-height: 2.05;
}
figure {
  margin-inline: 0;
}
figure img {
  width: 100%;
}
figcaption,
.credit {
  font-size: 0.8125rem;
  color: var(--ink-soft);
}
blockquote {
  margin: 2rem 0;
  padding-left: 1.25rem;
  border-left: 5px solid var(--area);
  font-family: var(--font-title);
  font-size: 1.25rem;
}
.places {
  margin-top: 3.5rem;
}
.places li {
  margin-top: 1.25rem;
}
.caution {
  margin-top: 1.5rem;
  font-size: 0.875rem;
  color: var(--ink-soft);
}
h2 {
  font-size: 1.5rem;
}
.sources {
  margin-top: 3rem;
  font-size: 0.875rem;
}
.sources h2 {
  margin-bottom: 0.4rem;
  font-size: 1.0625rem;
}
@media (min-width: 800px) {
  .hero {
    max-width: var(--reading-width);
    height: auto;
    aspect-ratio: 3 / 2;
    margin-inline: auto;
  }
}
/*
 * 広い画面では雑誌の見開きのように、左に絵、右に本文。
 * 絵はスクロールしても残り、本文の1行の長さは --reading-width のまま。
 */
@media (min-width: 1100px) {
  article {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, var(--reading-width));
    column-gap: clamp(2.5rem, 4vw, 5.5rem);
    align-items: start;
  }
  .visual {
    grid-column: 1;
    grid-row: 1 / span 4;
    position: sticky;
    top: 1.5rem;
  }
  .hero {
    max-width: none;
    aspect-ratio: 4 / 5;
    max-height: calc(100vh - 4rem);
    width: 100%;
  }
  header,
  .body,
  .places,
  .sources {
    grid-column: 2;
    max-width: none;
    margin-inline: 0;
  }
  header {
    margin-top: 0;
  }
}
</style>
