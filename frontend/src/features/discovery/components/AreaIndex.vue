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
  margin-top: 3.5rem;
}
h2 {
  font-size: 1.25rem;
}
ul {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;
  margin: 0.75rem 0 1rem;
}
a:not(.button) {
  display: block;
  padding: 0.6rem 0 0.5rem;
  border-bottom: 0.6rem solid var(--area);
  font-family: var(--font-title);
  font-weight: 700;
  font-size: 1.75rem;
  line-height: 1.3;
  text-decoration: none;
}
a:not(.button):hover {
  color: var(--area-text);
}
@media (min-width: 720px) {
  ul {
    grid-template-columns: repeat(4, 1fr);
    gap: 1.25rem;
  }
}
</style>
