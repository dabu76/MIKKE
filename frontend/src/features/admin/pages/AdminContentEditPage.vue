<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { onBeforeRouteLeave, RouterLink } from 'vue-router'

import { fetchAdminContent, saveAdminContent } from '@/shared/api/admin'
import { ApiError } from '@/shared/api/client'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { t } from '@/shared/i18n'
import type { AdminContentDetail, AdminContentInput, ContentStatus } from '@/shared/types/api'

const props = defineProps<{ id: string }>()
usePageTitle(t.admin.contentsTitle)

const STATUSES: { value: ContentStatus; label: string }[] = [
  { value: 'draft', label: t.admin.statusDraft },
  { value: 'published', label: t.admin.statusPublished },
  { value: 'archived', label: t.admin.statusArchived },
]

const detail = ref<AdminContentDetail | null>(null)
const form = ref<AdminContentInput | null>(null)
const savedJson = ref('')
const loadFailed = ref(false)
const saving = ref(false)
const message = ref<{ kind: 'ok' | 'error'; text: string } | null>(null)

function toForm(content: AdminContentDetail): AdminContentInput {
  return {
    title: content.title,
    summary: content.summary ?? '',
    status: content.status,
    paragraphs: content.paragraphs.length ? [...content.paragraphs] : [''],
    sources: content.sources.map((source) => ({ ...source })),
  }
}

function load(content: AdminContentDetail) {
  detail.value = content
  form.value = toForm(content)
  savedJson.value = JSON.stringify(form.value)
}

onMounted(async () => {
  try {
    load(await fetchAdminContent(props.id))
  } catch {
    loadFailed.value = true
  }
})

const dirty = computed(() => form.value !== null && JSON.stringify(form.value) !== savedJson.value)

onBeforeRouteLeave(() => !dirty.value || window.confirm(t.admin.leaveConfirm))

function move(index: number, step: -1 | 1) {
  const list = form.value!.paragraphs
  const target = index + step
  if (target < 0 || target >= list.length) return
  ;[list[index], list[target]] = [list[target]!, list[index]!]
}

async function save() {
  if (!form.value) return
  saving.value = true
  message.value = null
  try {
    const input: AdminContentInput = {
      ...form.value,
      summary: form.value.summary?.trim() || null,
      paragraphs: form.value.paragraphs.map((p) => p.trim()).filter(Boolean),
      sources: form.value.sources
        .filter((source) => source.title.trim())
        .map((source) => ({ title: source.title.trim(), url: source.url?.trim() || null })),
    }
    load(await saveAdminContent(props.id, input))
    message.value = { kind: 'ok', text: t.admin.saved }
  } catch (error) {
    message.value = {
      kind: 'error',
      text: error instanceof ApiError && error.status === 422 ? t.admin.saveInvalid : t.admin.saveFailed,
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section>
    <p><RouterLink :to="{ name: 'admin-contents' }">← {{ t.admin.backToList }}</RouterLink></p>

    <p v-if="loadFailed" class="error" role="alert">{{ t.admin.loadFailed }}</p>
    <form v-else-if="form && detail" class="editor" @submit.prevent="save">
      <label class="field">
        {{ t.admin.articleTitle }}
        <input v-model="form.title" type="text" maxlength="255" required lang="ja" />
      </label>

      <label class="field">
        {{ t.admin.articleSummary }}
        <textarea v-model="form.summary" rows="2" maxlength="1000" lang="ja" />
      </label>

      <fieldset class="field">
        <legend>{{ t.admin.articleStatus }}</legend>
        <label v-for="option in STATUSES" :key="option.value" class="inline">
          <input v-model="form.status" type="radio" :value="option.value" /> {{ option.label }}
        </label>
      </fieldset>

      <p v-if="detail.places.length" class="places">
        {{ t.admin.articlePlaces }}: <span lang="ja">{{ detail.places.map((place) => place.name).join('・') }}</span>
      </p>

      <fieldset class="field">
        <legend>{{ t.admin.paragraphs }}</legend>
        <div v-for="(_, index) in form.paragraphs" :key="index" class="paragraph">
          <textarea v-model="form.paragraphs[index]" rows="4" maxlength="5000" lang="ja" :aria-label="`${t.admin.paragraphs} ${index + 1}`" />
          <div class="tools">
            <button type="button" :disabled="index === 0" @click="move(index, -1)">{{ t.admin.moveUp }}</button>
            <button type="button" :disabled="index === form.paragraphs.length - 1" @click="move(index, 1)">{{ t.admin.moveDown }}</button>
            <button type="button" :disabled="form.paragraphs.length === 1" @click="form.paragraphs.splice(index, 1)">
              {{ t.admin.removeParagraph }}
            </button>
          </div>
        </div>
        <button type="button" class="add" @click="form.paragraphs.push('')">＋ {{ t.admin.addParagraph }}</button>
      </fieldset>

      <fieldset class="field">
        <legend>{{ t.admin.sources }}</legend>
        <div v-for="(source, index) in form.sources" :key="index" class="source">
          <input v-model="source.title" type="text" maxlength="500" :placeholder="t.admin.sourceTitle" :aria-label="t.admin.sourceTitle" />
          <input v-model="source.url" type="url" maxlength="1000" :placeholder="t.admin.sourceUrl" :aria-label="t.admin.sourceUrl" />
          <button type="button" @click="form.sources.splice(index, 1)">{{ t.admin.removeParagraph }}</button>
        </div>
        <button type="button" class="add" @click="form.sources.push({ title: '', url: '' })">＋ {{ t.admin.addSource }}</button>
      </fieldset>

      <div class="actions">
        <button type="submit" class="primary" :disabled="saving || !dirty">{{ saving ? t.admin.saving : t.admin.save }}</button>
        <RouterLink v-if="detail.status === 'published'" :to="{ name: 'content-detail', params: { id: detail.id } }" target="_blank">
          {{ t.admin.viewPublic }}
        </RouterLink>
        <p v-if="message" :class="message.kind === 'ok' ? 'ok' : 'error'" role="status">{{ message.text }}</p>
      </div>
    </form>
  </section>
</template>

<style scoped>
.editor {
  display: grid;
  gap: 1.25rem;
  max-width: var(--reading-width);
}
.field {
  display: grid;
  gap: 0.4rem;
  margin: 0;
  padding: 0;
  border: 0;
  font-weight: 700;
}
legend {
  margin-bottom: 0.4rem;
  font-weight: 700;
}
input[type='text'],
input[type='url'],
textarea {
  width: 100%;
  padding: 0.55rem 0.7rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
  font: inherit;
  font-weight: 400;
  line-height: 1.7;
}
.inline {
  display: inline-flex;
  gap: 0.3rem;
  align-items: center;
  margin-right: 1rem;
  font-weight: 400;
}
.places {
  margin: 0;
  color: var(--ink-soft);
}
.paragraph {
  display: grid;
  gap: 0.3rem;
  margin-bottom: 0.6rem;
}
.tools,
.source {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}
.source {
  margin-bottom: 0.5rem;
}
.source input {
  flex: 1 1 12rem;
}
button {
  min-height: 2.25rem;
  padding: 0 0.8rem;
  border: 1.5px solid var(--ink);
  background: var(--paper-light);
  font-weight: 400;
  cursor: pointer;
}
button:disabled {
  opacity: 0.4;
  cursor: default;
}
.add {
  justify-self: start;
}
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  align-items: center;
  position: sticky;
  bottom: 0;
  padding: 0.75rem 0;
  background: var(--paper);
}
.primary {
  min-height: 2.75rem;
  padding: 0 1.5rem;
  background: var(--ink);
  color: var(--paper-light);
  font-weight: 700;
}
.actions p {
  margin: 0;
}
.ok {
  color: var(--ink);
  font-weight: 700;
}
.error {
  color: var(--danger);
}
</style>
