<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'

import { t } from '@/shared/i18n'
import { fetchGooglePhoto, type GooglePhoto } from '@/shared/utils/googlePlaces'

/**
 * Google の場所写真。撮影者の表示は規約上必須。
 * 写真がない・読み込めないときは何も描かず unavailable を出すので、呼び出し側で代わりの絵を出す。
 */
const props = defineProps<{ placeId: string; alt: string; maxWidth?: number }>()
const emit = defineEmits<{ unavailable: [] }>()

const photo = ref<GooglePhoto | null>(null)

async function load() {
  photo.value = null
  try {
    photo.value = await fetchGooglePhoto(props.placeId, props.maxWidth)
  } catch {
    photo.value = null
  }
  if (!photo.value) emit('unavailable')
}

onMounted(load)
watch(() => props.placeId, load)
</script>

<template>
  <figure v-if="photo" class="google-photo">
    <img :src="photo.url" :alt="alt" referrerpolicy="no-referrer" @error="emit('unavailable')" />
    <figcaption>
      <template v-if="photo.authors.length">
        {{ t.photo.by }}
        <template v-for="(author, index) in photo.authors" :key="author.name">
          <template v-if="index > 0">{{ t.common.listSeparator }}</template>
          <a v-if="author.uri" :href="author.uri" target="_blank" rel="noopener noreferrer">{{ author.name }}</a>
          <span v-else>{{ author.name }}</span>
        </template>
        ·
      </template>
      <span class="google">Google Maps</span>
    </figcaption>
  </figure>
</template>

<style scoped>
.google-photo {
  margin: 0;
}
img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
figcaption {
  margin-top: 0.25rem;
  font-size: 0.75rem;
  color: var(--ink-soft);
  overflow-wrap: anywhere;
}
.google {
  font-family: Roboto, Arial, sans-serif;
  color: #5e5e5e;
  white-space: nowrap;
}
</style>
