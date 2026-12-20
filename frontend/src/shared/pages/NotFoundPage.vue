<script setup lang="ts">
import { RouterLink } from 'vue-router'

import { usePageTitle } from '@/shared/composables/usePageTitle'
import { t } from '@/shared/i18n'

usePageTitle(t.notFound.page)
</script>

<template>
  <section class="not-found">
    <h1>{{ t.notFound.page }}</h1>
    <p>{{ t.notFound.pageHint }}</p>
    <RouterLink to="/" class="button">{{ t.notFound.backHome }}</RouterLink>
  </section>
</template>

<style scoped>
.not-found {
  display: grid;
  justify-items: start;
  gap: 1rem;
  max-width: 480px;
  margin: 4rem auto;
  padding: 0 1.25rem;
}
</style>
