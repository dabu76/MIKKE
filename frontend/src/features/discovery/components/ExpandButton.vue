<script setup lang="ts">
import { t } from '@/shared/i18n'

defineProps<{ open: boolean; controls: string; title: string }>()
defineEmits<{ toggle: [] }>()
</script>

<template>
  <button type="button" class="button" :aria-expanded="open" :aria-controls="controls" @click="$emit('toggle')">
    {{ open ? t.home.collapse : t.home.expand }}<span class="visually-hidden">{{ t.common.colon }}{{ title }}</span>
  </button>
</template>
