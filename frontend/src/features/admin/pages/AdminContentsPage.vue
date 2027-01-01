<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import { fetchAdminContents } from '@/shared/api/admin'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { fill, formatDateTime, t } from '@/shared/i18n'
import type { AdminContentRow, ContentStatus } from '@/shared/types/api'

usePageTitle(t.admin.contentsTitle)

const rows = ref<AdminContentRow[]>([])
const loadFailed = ref(false)
const q = ref('')
const status = ref<'' | ContentStatus>('')

const STATUS_LABEL: Record<ContentStatus, string> = {
  draft: t.admin.statusDraft,
  published: t.admin.statusPublished,
  archived: t.admin.statusArchived,
}

onMounted(async () => {
  try {
    rows.value = await fetchAdminContents()
  } catch {
    loadFailed.value = true
  }
})

const visible = computed(() => {
  const keyword = q.value.trim()
  return rows.value.filter(
    (row) =>
      (!status.value || row.status === status.value) &&
      (!keyword || row.title.includes(keyword) || row.places.some((place) => place.includes(keyword))),
  )
})
const published = computed(() => rows.value.filter((row) => row.status === 'published').length)
</script>

<template>
  <section>
    <h1>{{ t.admin.contentsTitle }}</h1>
    <p class="note">{{ t.admin.contentsNote }}</p>

    <p v-if="loadFailed" class="error" role="alert">{{ t.admin.loadFailed }}</p>
    <template v-else>
      <p class="summary">{{ fill(t.admin.contentsSummary, { total: rows.length, published }) }}</p>
      <div class="filters">
        <select v-model="status" :aria-label="t.admin.articleStatus">
          <option value="">—</option>
          <option v-for="(label, key) in STATUS_LABEL" :key="key" :value="key">{{ label }}</option>
        </select>
        <input v-model="q" type="search" :placeholder="t.admin.search" :aria-label="t.admin.search" />
      </div>

      <ul class="list">
        <li v-for="row in visible" :key="row.id">
          <RouterLink :to="{ name: 'admin-content-edit', params: { id: row.id } }" class="row">
            <span class="status" :data-status="row.status">{{ STATUS_LABEL[row.status] }}</span>
            <strong class="title" lang="ja">{{ row.title }}</strong>
            <span class="meta">
              <span v-if="row.places.length" lang="ja">{{ row.places.join('・') }}</span>
              <span>{{ fill(t.admin.paragraphCount, { count: row.paragraph_count }) }}</span>
              <span v-if="row.updated_at">{{ formatDateTime(row.updated_at) }}</span>
            </span>
          </RouterLink>
        </li>
      </ul>
    </template>
  </section>
</template>

<style scoped>
.note,
.summary,
.meta {
  color: var(--ink-soft);
}
.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem 1rem;
  margin: 1rem 0;
}
.filters select,
.filters input {
  padding: 0.5rem 0.8rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
}
.filters input {
  flex: 1 1 14rem;
  min-width: 0;
}
.list {
  display: grid;
  gap: 0.5rem;
  padding: 0;
  list-style: none;
}
.row {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 0.2rem 0.75rem;
  align-items: baseline;
  padding: 0.75rem 1rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
  color: inherit;
  text-decoration: none;
}
.row:hover,
.row:focus-visible {
  background: var(--paper);
}
.status {
  padding: 0.1rem 0.5rem;
  border: 1.5px solid var(--ink);
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}
.status[data-status='published'] {
  background: var(--ink);
  color: var(--paper-light);
}
.title {
  font-size: 1.0625rem;
}
.meta {
  grid-column: 2;
  display: flex;
  flex-wrap: wrap;
  gap: 0 0.9rem;
  font-size: 0.8125rem;
}
.error {
  color: var(--danger);
}
</style>
