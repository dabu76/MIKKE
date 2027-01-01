<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'

import { fetchGoogleLinkTargets, linkGooglePlace } from '@/shared/api/admin'
import GooglePlacePhoto from '@/shared/components/GooglePlacePhoto.vue'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { fill, t } from '@/shared/i18n'
import type { GoogleLinkTarget } from '@/shared/types/api'
import { hasGoogleMapsKey } from '@/shared/utils/googleMaps'
import { searchGooglePlace, type GoogleMatch } from '@/shared/utils/googlePlaces'

usePageTitle(t.admin.googleTitle)

const targets = ref<GoogleLinkTarget[]>([])
const loadFailed = ref(false)
/** 検索結果。キーは kind:id。 */
const matches = reactive<Record<string, GoogleMatch[] | 'none' | 'error'>>({})
const chosen = reactive<Record<string, string>>({})
const saving = ref(false)
const searching = ref(false)
const progress = ref(0)
const searchError = ref(false)
/** 写真は1日の上限があるため、押したときだけ読み込む。 */
const shown = reactive<Record<string, boolean>>({})
const noPhoto = reactive<Record<string, string>>({})

const key = (target: GoogleLinkTarget) => `${target.kind}:${target.id}`
const unlinked = computed(() => targets.value.filter((target) => !target.google_place_id))
const linkedCount = computed(() => targets.value.length - unlinked.value.length)
const readyToSave = computed(() => unlinked.value.filter((target) => chosen[key(target)]))

onMounted(async () => {
  try {
    targets.value = await fetchGoogleLinkTargets()
  } catch {
    loadFailed.value = true
  }
})

/** 200m 以内で一番近いものを、そのまま選んでおく。管理者は外すだけでよい。 */
const AUTO_SELECT_M = 200

async function searchAll() {
  searching.value = true
  searchError.value = false
  progress.value = 0
  for (const target of unlinked.value) {
    const k = key(target)
    if (matches[k] && matches[k] !== 'error') {
      progress.value++
      continue
    }
    try {
      const found = await searchGooglePlace(target.name, target.location)
      matches[k] = found.length ? found : 'none'
      const best = found[0]
      if (best && best.distanceM <= AUTO_SELECT_M) chosen[k] = best.placeId
    } catch {
      matches[k] = 'error'
      searchError.value = true
    }
    progress.value++
    // Google に短時間で大量に送らないよう、少し間をあける。
    await new Promise((resolve) => setTimeout(resolve, 150))
  }
  searching.value = false
}

async function saveChosen() {
  saving.value = true
  for (const target of readyToSave.value) {
    const placeId = chosen[key(target)]!
    try {
      await linkGooglePlace(target, placeId)
      target.google_place_id = placeId
    } catch {
      searchError.value = true
    }
  }
  saving.value = false
}

async function unlink(target: GoogleLinkTarget) {
  await linkGooglePlace(target, null)
  target.google_place_id = null
}
</script>

<template>
  <section>
    <h1>{{ t.admin.googleTitle }}</h1>
    <p class="note">{{ t.admin.googleNote }}</p>

    <p v-if="!hasGoogleMapsKey" class="error" role="alert">{{ t.admin.googleNoKey }}</p>
    <p v-else-if="loadFailed" class="error" role="alert">{{ t.admin.loadFailed }}</p>

    <template v-else>
      <p class="summary">{{ fill(t.admin.googleSummary, { linked: linkedCount, total: targets.length }) }}</p>
      <div class="actions">
        <button type="button" class="primary" :disabled="searching || !unlinked.length" @click="searchAll">
          {{ searching ? fill(t.admin.googleSearching, { done: progress, total: unlinked.length }) : t.admin.googleSearchAll }}
        </button>
        <button type="button" :disabled="saving || !readyToSave.length" @click="saveChosen">
          {{ fill(t.admin.googleSaveChosen, { count: readyToSave.length }) }}
        </button>
      </div>
      <p v-if="searchError" class="error" role="alert">{{ t.admin.googleError }}</p>

      <ul class="list">
        <li v-for="target in unlinked" :key="key(target)">
          <div class="head">
            <span class="tag">{{ target.kind === 'place' ? t.admin.googlePublished : t.admin.googleCandidate }}</span>
            <strong lang="ja">{{ target.name }}</strong>
            <span v-if="target.address" class="address" lang="ja">{{ target.address }}</span>
          </div>
          <template v-if="Array.isArray(matches[key(target)])">
            <label v-for="match in matches[key(target)] as GoogleMatch[]" :key="match.placeId" class="match">
              <input v-model="chosen[key(target)]" type="radio" :name="key(target)" :value="match.placeId" />
              <span lang="ja">{{ match.name }}</span>
              <span class="distance" :class="{ far: match.distanceM > AUTO_SELECT_M }">{{ match.distanceM }}m</span>
            </label>
            <label class="match">
              <input v-model="chosen[key(target)]" type="radio" :name="key(target)" value="" />
              <span>{{ t.admin.googleNoneOfThese }}</span>
            </label>
          </template>
          <p v-else-if="matches[key(target)] === 'none'" class="muted">{{ t.admin.googleNotFound }}</p>
        </li>
      </ul>

      <h2>{{ t.admin.googleLinked }}</h2>
      <ul class="linked">
        <li v-for="target in targets.filter((item) => item.google_place_id)" :key="key(target)">
          <p v-if="noPhoto[key(target)]" class="no-photo">
            {{ noPhoto[key(target)] === 'no-photo' ? t.admin.photoNone : t.admin.photoFailed }}
            <small v-if="noPhoto[key(target)] !== 'no-photo'">{{ noPhoto[key(target)] }}</small>
          </p>
          <GooglePlacePhoto
            v-else-if="shown[key(target)]"
            :place-id="target.google_place_id!"
            :alt="target.name"
            :max-width="400"
            class="thumb"
            @unavailable="noPhoto[key(target)] = $event"
          />
          <button v-else type="button" class="show-photo" @click="shown[key(target)] = true">{{ t.admin.showPhoto }}</button>
          <div>
            <strong lang="ja">{{ target.name }}</strong>
            <button type="button" class="link-button" @click="unlink(target)">{{ t.admin.googleUnlink }}</button>
          </div>
        </li>
      </ul>
    </template>
  </section>
</template>

<style scoped>
.note,
.summary,
.muted,
.address {
  color: var(--ink-soft);
}
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin: 1rem 0;
}
.actions button {
  min-height: 2.75rem;
  padding: 0 1.1rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
  font-weight: 700;
}
.actions button.primary {
  background: var(--ink);
  color: var(--paper-light);
}
.actions button:disabled {
  opacity: 0.5;
}
.list,
.linked {
  display: grid;
  gap: 0.75rem;
  padding: 0;
  list-style: none;
}
.list {
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 30rem), 1fr));
  align-items: start;
}
.list > li,
.linked > li {
  padding: 0.75rem 1rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
}
.head {
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem 0.75rem;
  align-items: baseline;
}
.tag {
  padding: 0 0.4rem;
  border: 1.5px solid var(--ink);
  font-size: 0.75rem;
  font-weight: 700;
}
.address {
  font-size: 0.875rem;
}
.match {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  min-height: 2.25rem;
}
.distance {
  font-size: 0.875rem;
  color: var(--ink-soft);
}
.distance.far {
  color: var(--danger);
}
h2 {
  margin-top: 2rem;
  font-size: 1.25rem;
}
.linked {
  grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr));
}
.thumb {
  height: 9rem;
  margin-bottom: 0.4rem;
}
.thumb :deep(img) {
  height: 9rem;
}
.no-photo small {
  display: block;
  margin-top: 0.25rem;
  font-size: 0.75rem;
  overflow-wrap: anywhere;
}
.no-photo {
  display: grid;
  align-content: center;
  padding: 0.5rem;
  place-items: center;
  height: 9rem;
  margin-bottom: 0.4rem;
  border: 1.5px dashed var(--rule);
  color: var(--ink-soft);
  font-size: 0.875rem;
  text-align: center;
}
.show-photo {
  width: 100%;
  height: 9rem;
  margin-bottom: 0.4rem;
  border: 1.5px dashed var(--ink);
  background: var(--paper);
  font-weight: 700;
}
.link-button {
  display: block;
  margin-top: 0.25rem;
  padding: 0;
  border: 0;
  background: none;
  color: var(--ink-soft);
  text-decoration: underline;
}
.error {
  color: var(--danger);
}
</style>
