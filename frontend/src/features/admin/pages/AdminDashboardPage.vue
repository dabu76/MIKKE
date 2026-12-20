<script setup lang="ts">
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { t } from '@/shared/i18n'

usePageTitle(t.admin.dashboard)
</script>

<template>
  <section>
    <h1>{{ t.admin.dashboard }}</h1>
    <p>{{ t.admin.dashboardNote }}</p>
  </section>
</template>
