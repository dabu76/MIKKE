<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { fetchCandidates, reviewCandidate } from '@/shared/api/admin'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import GooglePlacePhoto from '@/shared/components/GooglePlacePhoto.vue'
import { fill, t } from '@/shared/i18n'
import type { PlaceCandidate, ReviewDecision, ReviewStatus } from '@/shared/types/api'
import { formatDistance } from '@/shared/utils/format'

usePageTitle(t.admin.candidates)

const tabs: ReviewStatus[] = ['pending', 'approved', 'held', 'rejected']
const decisions: { value: ReviewDecision; label: string }[] = [
  { value: 'approved', label: t.admin.approve },
  { value: 'held', label: t.admin.hold },
  { value: 'rejected', label: t.admin.reject },
]

const route = useRoute()
const router = useRouter()

function isStatus(value: unknown): value is ReviewStatus {
  return typeof value === 'string' && (tabs as string[]).includes(value)
}

// 絞り込みはURLに残し、再読み込みや戻るでも同じ一覧に戻れるようにする。
const review = ref<ReviewStatus>(isStatus(route.query.review) ? route.query.review : 'pending')
const near = ref(route.query.all !== '1')
const q = ref(typeof route.query.q === 'string' ? route.query.q : '')

const items = ref<PlaceCandidate[]>([])
const nextCursor = ref<string | null>(null)
const loading = ref(false)
const failed = ref(false)
const saving = ref<number | null>(null)
const saveError = ref<number | null>(null)
/** 判断した直後の候補。一覧からは消さずに「元に戻す」を出す。 */
const decided = ref<Record<number, ReviewDecision>>({})
/** Google の写真は1日の上限があるため、押したときだけ読み込む。 */
const googleShown = ref<Record<number, boolean>>({})
const googleNoPhoto = ref<Record<number, string>>({})

let controller: AbortController | null = null

async function load(more = false) {
  controller?.abort()
  controller = new AbortController()
  loading.value = true
  failed.value = false
  try {
    const page = await fetchCandidates(
      { review: review.value, near: near.value, q: q.value, cursor: more ? nextCursor.value : null },
      controller.signal,
    )
    items.value = more ? [...items.value, ...page.data] : page.data
    nextCursor.value = page.meta.next_cursor
    if (!more) decided.value = {}
  } catch (error) {
    if ((error as Error).name !== 'AbortError') failed.value = true
  } finally {
    loading.value = false
  }
}

let searchTimer: ReturnType<typeof setTimeout> | undefined
watch([review, near], () => {
  syncQuery()
  void load()
})
watch(q, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    syncQuery()
    void load()
  }, 300)
})

function syncQuery() {
  void router.replace({
    query: {
      review: review.value === 'pending' ? undefined : review.value,
      all: near.value ? undefined : '1',
      q: q.value.trim() || undefined,
    },
  })
}

onMounted(() => load())

/** 判断する。'undo' は今見ているタブの状態に戻す。 */
async function decide(candidate: PlaceCandidate, decision: ReviewDecision | 'undo') {
  saving.value = candidate.id
  saveError.value = null
  try {
    const updated = await reviewCandidate(candidate.id, decision === 'undo' ? review.value : decision)
    items.value = items.value.map((item) => (item.id === updated.id ? updated : item))
    if (decision === 'undo') delete decided.value[candidate.id]
    else decided.value[candidate.id] = decision
  } catch {
    saveError.value = candidate.id
  } finally {
    saving.value = null
  }
}

function mapUrl(candidate: PlaceCandidate): string {
  const { latitude, longitude } = candidate.location
  return `https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`
}
</script>

<template>
  <section>
    <h1>{{ t.admin.candidates }}</h1>
    <p class="note">{{ t.admin.candidatesNote }}</p>

    <div class="tabs" role="tablist">
      <button
        v-for="tab in tabs"
        :key="tab"
        type="button"
        role="tab"
        :aria-selected="review === tab"
        :class="{ active: review === tab }"
        @click="review = tab"
      >
        {{ t.admin.tabs[tab] }}
      </button>
    </div>

    <div class="filters">
      <label class="check"><input v-model="near" type="checkbox" /> {{ t.admin.nearOnly }}</label>
      <input v-model="q" type="search" :placeholder="t.admin.search" :aria-label="t.admin.search" />
    </div>

    <p v-if="failed" class="error" role="alert">{{ t.admin.loadFailed }}</p>
    <p v-else-if="!loading && items.length === 0" class="empty">{{ t.admin.empty }}</p>

    <ul class="list">
      <li v-for="item in items" :key="item.id" :class="{ done: decided[item.id] }">
        <div class="head">
          <span class="tag" :class="item.change_type">{{ t.admin.change[item.change_type] }}</span>
          <span v-if="item.category" class="category" lang="ja">{{ item.category }}</span>
          <span v-if="item.story" class="tag story-tag">{{ t.admin.hasStory }}</span>
        </div>
        <h2 lang="ja">{{ item.name }}</h2>
        <div v-if="item.photos.length" class="photos">
          <figure v-for="photo in item.photos" :key="photo.page_url">
            <img
              :src="photo.thumb_url"
              :width="photo.width ?? undefined"
              :height="photo.height ?? undefined"
              :alt="item.name"
              loading="lazy"
              referrerpolicy="no-referrer"
            />
            <figcaption>
              {{ t.admin.photoCredit }}: {{ photo.artist ?? '?' }} /
              <a v-if="photo.license_url" :href="photo.license_url" target="_blank" rel="noopener noreferrer">{{
                photo.license
              }}</a>
              <span v-else>{{ photo.license }}</span>
              /
              <a :href="photo.page_url" target="_blank" rel="noopener noreferrer">{{ photo.source }}</a>
            </figcaption>
          </figure>
        </div>
        <div v-else-if="item.google_place_id" class="photos">
          <p v-if="googleNoPhoto[item.id]" class="no-photo">
            {{ googleNoPhoto[item.id] === 'no-photo' ? t.admin.photoNone : t.admin.photoFailed }}
            <small v-if="googleNoPhoto[item.id] !== 'no-photo'">{{ googleNoPhoto[item.id] }}</small>
          </p>
          <GooglePlacePhoto
            v-else-if="googleShown[item.id]"
            :place-id="item.google_place_id"
            :alt="item.name"
            :max-width="640"
            class="google-thumb"
            @unavailable="googleNoPhoto[item.id] = $event"
          />
          <button v-else type="button" class="show-photo" @click="googleShown[item.id] = true">{{ t.admin.showPhoto }}</button>
        </div>
        <p v-if="item.kana" class="kana" lang="ja">{{ item.kana }}</p>
        <p v-if="item.address" lang="ja">{{ item.address }}</p>
        <p v-if="item.place" class="same">{{ fill(t.admin.sameAs, { name: item.place.name }) }}</p>
        <p class="where">
          {{
            item.region && item.distance_m !== null
              ? fill(t.admin.nearRegion, { region: item.region.name, distance: formatDistance(item.distance_m) })
              : t.admin.farFromAreas
          }}
        </p>
        <p v-if="item.description" class="description" lang="ja">{{ item.description }}</p>

        <details v-if="item.story" class="story" open>
          <summary>{{ t.admin.storyDraft }}</summary>
          <p v-if="item.story.written_by" class="by">{{ item.story.written_by }}</p>
          <div class="draft" lang="ja">{{ item.story.draft }}</div>
          <p v-if="item.story.notes" class="notes"><strong>{{ t.admin.storyNotes }}:</strong> <span lang="ja">{{ item.story.notes }}</span></p>
          <div v-if="item.story.sources.length" class="sources">
            <strong>{{ t.admin.storySources }}</strong>
            <ul>
              <li v-for="src in item.story.sources" :key="src.url" lang="ja">
                <a :href="src.url" target="_blank" rel="noopener noreferrer">{{ src.title }}</a>
                <span v-if="src.license" class="license">（{{ src.license }}）</span>
              </li>
            </ul>
          </div>
        </details>
        <p class="links">
          <a :href="mapUrl(item)" target="_blank" rel="noopener noreferrer">{{ t.admin.openMap }}</a>
          <a v-if="item.url" :href="item.url" target="_blank" rel="noopener noreferrer">{{ t.admin.website }}</a>
          <span v-if="item.tel">{{ item.tel }}</span>
        </p>

        <div v-if="decided[item.id]" class="actions">
          <span class="result" role="status">{{ t.admin.reviewed[decided[item.id]!] }}</span>
          <button type="button" :disabled="saving === item.id" @click="decide(item, 'undo')">
            {{ t.admin.undo }}
          </button>
        </div>
        <div v-else class="actions">
          <button
            v-for="d in decisions.filter((d) => d.value !== review)"
            :key="d.value"
            type="button"
            :class="d.value"
            :disabled="saving === item.id"
            @click="decide(item, d.value)"
          >
            {{ d.label }}
          </button>
        </div>
        <p v-if="saveError === item.id" class="error" role="alert">{{ t.admin.reviewFailed }}</p>
      </li>
    </ul>

    <button v-if="nextCursor" type="button" class="more" :disabled="loading" @click="load(true)">
      {{ t.admin.more }}
    </button>

    <p class="source">{{ t.admin.source }}</p>
  </section>
</template>

<style scoped>
.tabs {
  display: flex;
  flex-wrap: wrap;
  margin-top: 1rem;
  border-bottom: 1.5px solid var(--ink);
}
.tabs button {
  min-height: 2.75rem;
  padding: 0 1rem;
  border: 0;
  background: none;
  font-weight: 700;
  color: var(--ink-soft);
}
.tabs button.active {
  background: var(--ink);
  color: var(--paper-light);
}
.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem 1.5rem;
  align-items: center;
  margin: 1rem 0;
}
.check {
  display: inline-flex;
  gap: 0.4rem;
  align-items: center;
  min-height: 2.75rem;
}
.filters input[type='search'] {
  flex: 1 1 16rem;
  min-width: 0;
  padding: 0.55rem 0.9rem;
  border: 1.5px solid var(--ink);
  border-radius: 0;
  background: var(--paper-light);
}
/* 候補カードは幅に合わせて1〜3列。 */
.list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 34rem), 1fr));
  gap: 1rem;
  align-items: start;
  padding: 0;
  list-style: none;
}
.list > li {
  padding: 1rem 1.25rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
}
.list > li.done {
  opacity: 0.6;
}
.list p {
  margin: 0.25rem 0;
}
.head {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  font-size: 0.8125rem;
}
.tag {
  padding: 0.05rem 0.5rem;
  border: 1.5px solid var(--ink);
  font-weight: 700;
}
.tag.new {
  background: var(--ink);
  color: var(--paper-light);
}
.tag.removed {
  border-color: var(--danger);
  color: var(--danger);
}
.category,
.kana,
.where {
  color: var(--ink-soft);
}
h2 {
  margin: 0.35rem 0 0;
  font-size: 1.25rem;
}
.kana {
  font-size: 0.8125rem;
}
.same {
  font-weight: 700;
}
.description {
  white-space: pre-line;
  font-size: 0.9375rem;
}
.links {
  display: flex;
  flex-wrap: wrap;
  gap: 0 1rem;
}
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  align-items: center;
  margin-top: 0.75rem;
}
.actions button,
.more {
  min-height: 2.75rem;
  padding: 0 1.1rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
  font-weight: 700;
}
.actions button.approved {
  background: var(--ink);
  color: var(--paper-light);
}
.actions button:disabled {
  opacity: 0.5;
}
.result {
  font-weight: 700;
}
.photos {
  display: flex;
  gap: 0.75rem;
  margin: 0.6rem 0;
  overflow-x: auto;
}
.photos figure {
  flex: 0 0 auto;
  width: min(20rem, 80%);
  margin: 0;
}
.photos img {
  display: block;
  width: 100%;
  height: 12rem;
  object-fit: cover;
  border: 1.5px solid var(--ink);
}
.no-photo {
  color: var(--ink-soft);
  font-size: 0.875rem;
}
.show-photo {
  min-height: 2.75rem;
  padding: 0 1rem;
  border: 1.5px dashed var(--ink);
  background: var(--paper);
  font-weight: 700;
}
.google-thumb {
  width: min(20rem, 80%);
}
.google-thumb :deep(img) {
  height: 12rem;
  border: 1.5px solid var(--ink);
}
.photos figcaption {
  margin-top: 0.2rem;
  font-size: 0.75rem;
  color: var(--ink-soft);
  overflow-wrap: anywhere;
}
.story {
  margin-top: 0.75rem;
  padding: 0.75rem 1rem;
  border-left: 4px solid var(--ink);
  background: var(--paper);
}
.story summary {
  font-weight: 700;
  cursor: pointer;
}
.story .by,
.story .license {
  font-size: 0.8125rem;
  color: var(--ink-soft);
}
.story .draft {
  margin: 0.5rem 0;
  white-space: pre-line;
  line-height: 1.9;
}
.story .notes {
  font-size: 0.875rem;
}
.story .sources {
  font-size: 0.875rem;
}
.story ul {
  margin: 0.25rem 0 0;
  padding-left: 1.2rem;
}
.tag.story-tag {
  border-style: dashed;
}
.error {
  color: var(--danger);
}
.empty,
.source {
  color: var(--ink-soft);
}
.more {
  display: block;
  margin: 1.25rem auto 0;
}
.source {
  margin-top: 2rem;
  font-size: 0.8125rem;
}
</style>
