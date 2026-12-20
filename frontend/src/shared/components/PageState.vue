<script setup lang="ts">
import { RouterLink } from 'vue-router'

import type { ResourceState } from '@/shared/composables/useResource'
import { t } from '@/shared/i18n'

/** 詳細画面の、本文を出せないときの表示。 */
defineProps<{ state: Exclude<ResourceState, 'ready'>; subject: 'content' | 'place' }>()
defineEmits<{ retry: [] }>()
</script>

<template>
  <div class="page-state" role="status">
    <p v-if="state === 'loading'">{{ t.common.loading }}</p>
    <template v-else-if="state === 'not-found'">
      <h1>{{ t.notFound[subject] }}</h1>
      <p>{{ t.notFound.resourceHint }}</p>
      <RouterLink :to="{ name: 'explore' }" class="button">{{ t.notFound.exploreOthers }}</RouterLink>
    </template>
    <template v-else>
      <h1>{{ t.common.loadFailed }}</h1>
      <p>{{ t.common.checkConnection }}</p>
      <button type="button" class="button" @click="$emit('retry')">{{ t.common.reload }}</button>
    </template>
  </div>
</template>

<style scoped>
.page-state {
  display: grid;
  justify-items: start;
  gap: 1rem;
  min-height: 60vh;
  align-content: start;
  padding: 3rem 0;
}
</style>
