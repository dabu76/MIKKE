<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import { fetchCandidateSummary } from '@/shared/api/admin'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { fill, formatDateTime, t } from '@/shared/i18n'
import type { CandidateSummary } from '@/shared/types/api'

usePageTitle(t.admin.dashboard)

const summary = ref<CandidateSummary | null>(null)
const failed = ref(false)

onMounted(async () => {
  try {
    summary.value = await fetchCandidateSummary()
  } catch {
    failed.value = true
  }
})

const lastRun = computed(() => {
  const run = summary.value?.last_run
  if (!run) return t.admin.lastRunNone
  const values = {
    date: formatDateTime(run.finished_at ?? run.started_at),
    fetched: run.fetched_count,
    new: run.new_count,
    changed: run.changed_count,
    removed: run.removed_count,
  }
  if (run.status === 'failed') return fill(t.admin.runFailed, values)
  if (run.status === 'running') return fill(t.admin.runRunning, { date: formatDateTime(run.started_at) })
  return fill(t.admin.runSucceeded, values)
})
</script>

<template>
  <section>
    <h1>{{ t.admin.dashboard }}</h1>
    <p class="note">{{ t.admin.dashboardNote }}</p>

    <p v-if="failed" class="error" role="alert">{{ t.admin.loadFailed }}</p>

    <template v-else-if="summary">
      <h2>{{ t.admin.candidates }}</h2>
      <dl class="counts">
        <div class="total">
          <dt>{{ t.admin.pendingTotal }}</dt>
          <dd>{{ summary.pending.total }}</dd>
        </div>
        <div>
          <dt>{{ t.admin.pendingNear }}</dt>
          <dd>{{ summary.pending.near }}</dd>
        </div>
        <div>
          <dt>{{ t.admin.pendingNew }}</dt>
          <dd>{{ summary.pending.new }}</dd>
        </div>
        <div>
          <dt>{{ t.admin.pendingChanged }}</dt>
          <dd>{{ summary.pending.changed }}</dd>
        </div>
        <div>
          <dt>{{ t.admin.pendingRemoved }}</dt>
          <dd>{{ summary.pending.removed }}</dd>
        </div>
      </dl>
      <div class="links">
        <RouterLink :to="{ name: 'admin-candidates' }" class="button">{{ t.admin.reviewNow }}</RouterLink>
        <RouterLink :to="{ name: 'admin-contents' }" class="button secondary">{{ t.admin.contentsTitle }}</RouterLink>
        <RouterLink :to="{ name: 'admin-place-photos' }" class="button secondary">{{ t.admin.photosTitle }}</RouterLink>
        <RouterLink :to="{ name: 'admin-google-places' }" class="button secondary">{{ t.admin.googleTitle }}</RouterLink>
      </div>

      <h2>{{ t.admin.lastRun }}</h2>
      <p :class="{ error: summary.last_run?.status === 'failed' }">{{ lastRun }}</p>
      <p v-if="summary.last_run?.error" class="detail">{{ summary.last_run.error }}</p>
    </template>
  </section>
</template>

<style scoped>
.note {
  color: var(--ink-soft);
}
h2 {
  margin-top: 2.25rem;
  font-size: 1.25rem;
}
.counts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(9.5rem, 1fr));
  gap: 0.75rem;
  margin: 0.75rem 0 1.25rem;
}
.counts div {
  padding: 0.75rem 1rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
}
.counts dt {
  font-size: 0.875rem;
  color: var(--ink-soft);
}
.counts dd {
  margin: 0.15rem 0 0;
  font-family: var(--font-title);
  font-size: 1.75rem;
  font-weight: 700;
}
.counts .total {
  background: var(--ink);
  color: var(--paper-light);
}
.counts .total dt {
  color: inherit;
}
.button {
  display: inline-flex;
  align-items: center;
  min-height: 2.75rem;
  padding: 0 1.25rem;
  background: var(--ink);
  color: var(--paper-light);
  font-weight: 700;
  text-decoration: none;
}
.links {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.button.secondary {
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
  color: var(--ink);
}
.error {
  color: var(--danger);
}
.detail {
  font-size: 0.875rem;
  color: var(--ink-soft);
  overflow-wrap: anywhere;
}
</style>
