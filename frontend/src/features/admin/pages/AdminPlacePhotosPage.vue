<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'

import { deletePlacePhoto, fetchPlacePhotoTargets, uploadPlacePhoto } from '@/shared/api/admin'
import { ApiError } from '@/shared/api/client'
import StoredPhoto from '@/shared/components/StoredPhoto.vue'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { fill, t } from '@/shared/i18n'
import type { PlacePhotoTarget } from '@/shared/types/api'

usePageTitle(t.admin.photosTitle)

const LICENSES = ['own', 'permission', 'CC BY 4.0', 'CC BY-SA 4.0', 'CC0', 'Public domain'] as const

const places = ref<PlacePhotoTarget[]>([])
const loadFailed = ref(false)
const filter = ref<'all' | 'missing'>('missing')
const q = ref('')

/** 開いているアップロード欄（場所ごと）。 */
const forms = reactive<Record<string, { file: File | null; attribution: string; license: string; sourceUrl: string; saving: boolean; error: string }>>({})

onMounted(async () => {
  try {
    places.value = await fetchPlacePhotoTargets()
  } catch {
    loadFailed.value = true
  }
})

const visible = computed(() =>
  places.value.filter(
    (place) =>
      (filter.value === 'all' || place.photos.length === 0) && (!q.value.trim() || place.name.includes(q.value.trim())),
  ),
)
const withPhotos = computed(() => places.value.filter((place) => place.photos.length).length)

function open(place: PlacePhotoTarget) {
  forms[place.id] ??= { file: null, attribution: '', license: 'own', sourceUrl: '', saving: false, error: '' }
}

function pick(place: PlacePhotoTarget, event: Event) {
  forms[place.id]!.file = (event.target as HTMLInputElement).files?.[0] ?? null
}

async function upload(place: PlacePhotoTarget) {
  const form = forms[place.id]!
  if (!form.file || !form.attribution.trim()) return
  form.saving = true
  form.error = ''
  try {
    const photo = await uploadPlacePhoto(place.id, {
      file: form.file,
      attribution: form.attribution.trim(),
      license: form.license,
      sourceUrl: form.sourceUrl.trim() || undefined,
    })
    place.photos.push(photo)
    delete forms[place.id]
  } catch (error) {
    form.error = error instanceof ApiError && error.status === 422 ? t.admin.photoInvalid : t.admin.photoUploadFailed
  } finally {
    form.saving = false
  }
}

async function remove(place: PlacePhotoTarget, mediaId: number) {
  if (!window.confirm(t.admin.photoDeleteConfirm)) return
  await deletePlacePhoto(place.id, mediaId)
  place.photos = place.photos.filter((photo) => photo.id !== mediaId)
}
</script>

<template>
  <section>
    <h1>{{ t.admin.photosTitle }}</h1>
    <p class="note">{{ t.admin.photosNote }}</p>

    <p v-if="loadFailed" class="error" role="alert">{{ t.admin.loadFailed }}</p>
    <template v-else>
      <p class="summary">{{ fill(t.admin.photosSummary, { done: withPhotos, total: places.length }) }}</p>
      <div class="filters">
        <label><input v-model="filter" type="radio" value="missing" /> {{ t.admin.photosMissing }}</label>
        <label><input v-model="filter" type="radio" value="all" /> {{ t.admin.photosAll }}</label>
        <input v-model="q" type="search" :placeholder="t.admin.search" :aria-label="t.admin.search" />
      </div>

      <ul class="list">
        <li v-for="place in visible" :key="place.id">
          <div class="head">
            <strong lang="ja">{{ place.name }}</strong>
            <span v-if="place.region" class="region" lang="ja">{{ place.region }}</span>
          </div>

          <div v-if="place.photos.length" class="photos">
            <div v-for="photo in place.photos" :key="photo.id" class="photo">
              <StoredPhoto :photo="photo" :alt="place.name" />
              <button type="button" class="link-button" @click="remove(place, photo.id)">{{ t.admin.photoDelete }}</button>
            </div>
          </div>

          <form v-if="forms[place.id]" class="upload" @submit.prevent="upload(place)">
            <label>
              {{ t.admin.photoFile }}
              <input type="file" accept="image/jpeg,image/png,image/webp" required @change="pick(place, $event)" />
            </label>
            <label>
              {{ t.admin.photoAttribution }}
              <input v-model="forms[place.id]!.attribution" type="text" maxlength="200" required />
            </label>
            <label>
              {{ t.admin.photoLicense }}
              <select v-model="forms[place.id]!.license">
                <option v-for="license in LICENSES" :key="license" :value="license">
                  {{ t.admin.licenses[license] ?? license }}
                </option>
              </select>
            </label>
            <label>
              {{ t.admin.photoSourceUrl }}
              <input v-model="forms[place.id]!.sourceUrl" type="url" maxlength="1000" placeholder="https://" />
            </label>
            <p class="hint">{{ t.admin.photoRule }}</p>
            <p v-if="forms[place.id]!.error" class="error" role="alert">{{ forms[place.id]!.error }}</p>
            <div class="actions">
              <button type="submit" class="primary" :disabled="forms[place.id]!.saving">{{ t.admin.photoUpload }}</button>
              <button type="button" @click="delete forms[place.id]">{{ t.admin.cancel }}</button>
            </div>
          </form>
          <button v-else type="button" class="add" @click="open(place)">+ {{ t.admin.photoAdd }}</button>
        </li>
      </ul>
    </template>
  </section>
</template>

<style scoped>
.note,
.summary,
.region,
.hint {
  color: var(--ink-soft);
}
.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem 1.25rem;
  align-items: center;
  margin: 1rem 0;
}
.filters input[type='search'] {
  flex: 1 1 14rem;
  min-width: 0;
  padding: 0.5rem 0.8rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
}
.list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 24rem), 1fr));
  gap: 1rem;
  align-items: start;
  padding: 0;
  list-style: none;
}
.list > li {
  padding: 0.9rem 1rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
}
.head {
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem 0.75rem;
  align-items: baseline;
}
.region {
  font-size: 0.875rem;
}
.photos {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(9rem, 1fr));
  gap: 0.6rem;
  margin-top: 0.6rem;
}
.photo :deep(img) {
  height: 7rem;
}
.upload {
  display: grid;
  gap: 0.6rem;
  margin-top: 0.75rem;
}
.upload label {
  display: grid;
  gap: 0.2rem;
  font-size: 0.875rem;
  font-weight: 700;
}
.upload input,
.upload select {
  padding: 0.45rem 0.6rem;
  border: 1.5px solid var(--ink);
  background: var(--paper);
  font-weight: 400;
}
.hint {
  font-size: 0.8125rem;
}
.actions {
  display: flex;
  gap: 0.5rem;
}
.actions button,
.add {
  min-height: 2.75rem;
  padding: 0 1rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
  font-weight: 700;
}
.add {
  margin-top: 0.75rem;
  border-style: dashed;
}
.actions .primary {
  background: var(--ink);
  color: var(--paper-light);
}
.link-button {
  padding: 0;
  border: 0;
  background: none;
  color: var(--ink-soft);
  font-size: 0.8125rem;
  text-decoration: underline;
}
.error {
  color: var(--danger);
}
</style>
