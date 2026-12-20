<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue'

import { t } from '@/shared/i18n'
import type { Place } from '@/shared/types/api'
import {
  GOOGLE_MAP_ID,
  hasGoogleMapsKey,
  loadGoogleMaps,
  onGoogleMapsAuthFailure,
} from '@/shared/utils/googleMaps'

const props = defineProps<{
  places: Place[]
  selectedId?: string | null
  origin?: { latitude: number; longitude: number } | null
}>()
const emit = defineEmits<{ select: [id: string] }>()

const state = ref<'loading' | 'ready' | 'unavailable'>(hasGoogleMapsKey ? 'loading' : 'unavailable')
const container = useTemplateRef<HTMLElement>('container')
const map = shallowRef<google.maps.Map>()
const markers = new Map<string, google.maps.marker.AdvancedMarkerElement>()
let originMarker: google.maps.marker.AdvancedMarkerElement | undefined
let disposed = false

const toLatLng = (point: { latitude: number; longitude: number }) => ({ lat: point.latitude, lng: point.longitude })

const stopListening = onGoogleMapsAuthFailure(() => (state.value = 'unavailable'))

onMounted(async () => {
  if (!hasGoogleMapsKey) return
  try {
    await loadGoogleMaps()
  } catch {
    state.value = 'unavailable'
    return
  }
  // 非表示のまま作ると大きさが0になり、表示範囲の計算がずれる。
  state.value = 'ready'
  await nextTick()
  if (disposed || !container.value) return
  map.value = new google.maps.Map(container.value, {
    mapId: GOOGLE_MAP_ID,
    center: { lat: 34.6705, lng: 135.5015 },
    zoom: 15,
    streetViewControl: false,
    mapTypeControl: false,
    fullscreenControl: false,
  })
})

function createPin(place: Place): HTMLElement {
  const pin = document.createElement('span')
  pin.className = 'mikke-pin'
  pin.dataset.area = place.region.slug
  return pin
}

function draw() {
  if (!map.value) return
  markers.forEach((marker) => (marker.map = null))
  markers.clear()
  if (originMarker) originMarker.map = null
  originMarker = undefined

  const bounds = new google.maps.LatLngBounds()
  for (const place of props.places) {
    const marker = new google.maps.marker.AdvancedMarkerElement({
      map: map.value,
      position: toLatLng(place.location),
      title: place.name,
      content: createPin(place),
      gmpClickable: true,
    })
    marker.addListener('click', () => emit('select', place.id))
    markers.set(place.id, marker)
    bounds.extend(toLatLng(place.location))
  }
  if (props.origin) {
    const dot = document.createElement('span')
    dot.className = 'mikke-origin'
    originMarker = new google.maps.marker.AdvancedMarkerElement({
      map: map.value,
      position: toLatLng(props.origin),
      title: t.map.origin,
      content: dot,
    })
    bounds.extend(toLatLng(props.origin))
  }
  if (props.places.length + (props.origin ? 1 : 0) > 1) map.value.fitBounds(bounds, 48)
  else if (props.places[0]) {
    map.value.setCenter(toLatLng(props.places[0].location))
    map.value.setZoom(17)
  }
  highlight()
}

function highlight() {
  markers.forEach((marker, id) => {
    ;(marker.content as HTMLElement).classList.toggle('is-selected', id === props.selectedId)
    marker.zIndex = id === props.selectedId ? 1 : 0
  })
}

watch([map, () => props.places, () => props.origin], draw)
watch(() => props.selectedId, highlight)

onBeforeUnmount(() => {
  disposed = true
  stopListening()
  markers.forEach((marker) => (marker.map = null))
})
</script>

<template>
  <div class="map-frame" :class="{ unavailable: state === 'unavailable' }">
    <div v-show="state === 'ready'" ref="container" class="canvas" />
    <p v-if="state === 'loading'" class="note" role="status">{{ t.map.loading }}</p>
    <p v-else-if="state === 'unavailable'" class="note" role="status">
      {{ t.map.unavailable }}
    </p>
  </div>
</template>

<style scoped>
.map-frame {
  display: grid;
  background: color-mix(in srgb, var(--ink) 7%, var(--paper-light));
}
.map-frame.map-frame.unavailable {
  height: auto;
  min-height: 0;
  align-self: start;
}
.canvas {
  width: 100%;
  height: 100%;
}
.note {
  place-self: center;
  max-width: 24em;
  padding: 1.25rem;
  font-size: 0.9375rem;
}
</style>

<!-- マーカーはGoogleマップの中に描かれるため、scopedにできない。 -->
<style>
.mikke-pin {
  display: block;
  width: 1.25rem;
  height: 1.25rem;
  border: 2.5px solid var(--ink);
  border-radius: 50% 50% 50% 0;
  background: var(--area);
  transform: rotate(-45deg);
  transform-origin: 50% 100%;
}
.mikke-pin.is-selected {
  width: 1.9rem;
  height: 1.9rem;
}
.mikke-origin {
  display: block;
  width: 1rem;
  height: 1rem;
  border: 3px solid var(--paper-light);
  border-radius: 50%;
  background: var(--ink);
  box-shadow: 0 0 0 2px var(--ink);
}
</style>
