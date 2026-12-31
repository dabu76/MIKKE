<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'

import { t } from '@/shared/i18n'
import {
  fetchGooglePhoto,
  inspectGooglePlace,
  inspectRegions,
  inspectSamplePlace,
  NoGooglePhotoError,
  type GooglePhoto,
} from '@/shared/utils/googlePlaces'

/**
 * Google の場所写真。撮影者の表示は規約上必須。
 * 写真がない・読み込めないときは何も描かず unavailable を出すので、呼び出し側で代わりの絵を出す。
 */
const props = defineProps<{ placeId: string; alt: string; maxWidth?: number }>()
/** reason: 'no-photo'（写真がない）、'image'（画像を表示できない）、それ以外は Google からのエラー文。 */
const emit = defineEmits<{ unavailable: [reason: string] }>()

const photo = ref<GooglePhoto | null>(null)

async function load() {
  photo.value = null
  try {
    photo.value = await fetchGooglePhoto(props.placeId, props.maxWidth)
    if (!photo.value) emit('unavailable', 'no-photo')
  } catch (error) {
    // 原因（キーの制限・1日の上限など）を確かめられるよう、エラー文をそのまま渡す。
    console.warn('Google の写真を読み込めませんでした', props.placeId, error)
    photo.value = null
    // 原因を調べるため、API に直接問い合わせた返事も添える。
    const raw =
      error instanceof NoGooglePhotoError
        ? ` || id: ${props.placeId} || API: ${await inspectGooglePlace(props.placeId)} || ${await inspectSamplePlace()} || ${await inspectRegions(props.placeId)}`
        : ''
    emit('unavailable', describeError(error) + raw)
  }
}

function describeError(error: unknown): string {
  if (error instanceof NoGooglePhotoError) return `Google: 「${error.placeName}」 photos=${error.photoCount}`
  if (error instanceof Error) return [error.name, (error as { code?: string }).code, error.message].filter(Boolean).join(' / ')
  return String(error)
}

function onImageError() {
  console.warn('Google の写真の画像を表示できませんでした', props.placeId)
  photo.value = null
  emit('unavailable', 'image')
}

onMounted(load)
watch(() => props.placeId, load)
</script>

<template>
  <figure v-if="photo" class="google-photo">
    <!-- キーは「このサイトからだけ使える」制限つき。Google がそれを確かめるため、リファラーを送る（no-referrer にしない）。 -->
    <img :src="photo.url" :alt="alt" @error="onImageError" />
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
