<script setup lang="ts">
import { computed } from 'vue'

import { usePageTitle } from '@/shared/composables/usePageTitle'
import { t } from '@/shared/i18n'

/** 利用規約・プライバシーポリシー（Google Maps Platform の規約で公開が必要）。 */
const props = defineProps<{ kind: 'terms' | 'privacy' }>()

const title = computed(() => (props.kind === 'terms' ? t.legal.termsTitle : t.legal.privacyTitle))
const paragraphs = computed(() => (props.kind === 'terms' ? t.legal.terms : t.legal.privacy))
usePageTitle(() => title.value)
</script>

<template>
  <article class="legal">
    <h1>{{ title }}</h1>
    <p class="updated">{{ t.legal.updated }}</p>
    <ol>
      <li v-for="paragraph in paragraphs" :key="paragraph">{{ paragraph }}</li>
    </ol>
    <ul class="links">
      <template v-if="kind === 'terms'">
        <li><a href="https://policies.google.com/terms" target="_blank" rel="noopener">{{ t.legal.googleTerms }}</a></li>
        <li>
          <a href="https://maps.google.com/help/terms_maps/" target="_blank" rel="noopener">{{ t.legal.googleMapsTerms }}</a>
        </li>
      </template>
      <li><a href="https://policies.google.com/privacy" target="_blank" rel="noopener">{{ t.legal.googlePrivacy }}</a></li>
    </ul>
  </article>
</template>

<style scoped>
.legal {
  max-width: 44rem;
  padding-block: 1rem 3rem;
}
h1 {
  font-size: 2rem;
}
.updated {
  color: var(--ink-soft);
  font-size: 0.875rem;
}
ol {
  display: grid;
  gap: 0.75rem;
  margin-top: 1.5rem;
  padding-left: 1.4rem;
  line-height: 1.85;
}
.links {
  margin-top: 1.5rem;
  padding-left: 1.2rem;
}
</style>
