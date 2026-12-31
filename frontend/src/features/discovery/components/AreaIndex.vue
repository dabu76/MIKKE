<script setup lang="ts">
import { onMounted, shallowRef } from 'vue'
import { RouterLink } from 'vue-router'

import { fetchRegions } from '@/shared/api/discovery'
import { labelName, t } from '@/shared/i18n'
import type { Label } from '@/shared/types/api'

const regions = shallowRef<Label[]>([])

onMounted(async () => {
  try {
    regions.value = await fetchRegions()
  } catch {
    // 「さがす」からも地域を選べるため、ここでは出さないだけにする。
  }
})
</script>

<template>
  <section v-if="regions.length" aria-labelledby="area-index">
    <h2 id="area-index">{{ t.home.areaHeading }}</h2>
    <ul>
      <li v-for="region in regions" :key="region.slug" :data-area="region.slug">
        <RouterLink :to="{ name: 'explore', query: { region: region.slug } }">{{ labelName(region) }}</RouterLink>
      </li>
    </ul>
    <RouterLink :to="{ name: 'explore', query: { near: '1' } }" class="button">{{ t.home.nearMe }}</RouterLink>
  </section>
</template>

<style scoped>
section {
  margin-top: var(--space-section);
}
h2 {
  font-size: clamp(1.25rem, 1.1rem + 0.5vw, 1.625rem);
}
/* 狭い画面は2列、広がるにつれて4列に。 */
ul {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(45%, 9rem), 1fr));
  gap: clamp(0.75rem, 0.5rem + 1vw, 1.75rem);
  margin: 0.75rem 0 1rem;
}
a:not(.button) {
  display: block;
  padding: 0.6rem 0 0.5rem;
  border-bottom: 0.6rem solid var(--area);
  font-family: var(--font-title);
  font-weight: 700;
  font-size: clamp(1.5rem, 1.1rem + 1.3vw, 2.5rem);
  line-height: 1.3;
  text-decoration: none;
}
a:not(.button):hover {
  color: var(--area-text);
}
</style>
