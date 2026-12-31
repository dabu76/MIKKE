<script setup lang="ts">
import { RouterLink, RouterView } from 'vue-router'

import { t } from '@/shared/i18n'
</script>

<template>
  <div class="public-layout">
    <a href="#main" class="skip">{{ t.nav.skip }}</a>
    <header class="site-header">
      <RouterLink to="/" class="brand" :aria-label="t.nav.home">MIKKE</RouterLink>
      <nav :aria-label="t.nav.label">
        <RouterLink to="/">{{ t.nav.features }}</RouterLink>
        <RouterLink to="/explore">{{ t.nav.explore }}</RouterLink>
      </nav>
    </header>
    <main id="main" class="site-main" tabindex="-1">
      <!-- 詳細から戻ったとき、開いていた一覧と読み込み済みのデータをそのまま見せる。 -->
      <RouterView v-slot="{ Component }">
        <KeepAlive :include="['DiscoveryHomePage', 'ExplorePage']">
          <component :is="Component" />
        </KeepAlive>
      </RouterView>
    </main>
    <footer class="site-footer">
      <p class="catch">{{ t.footer.catch }}</p>
      <p>
        {{ t.footer.osmBefore }}<a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>{{ t.footer.osmAfter }}
      </p>
      <p class="legal-links">
        <RouterLink :to="{ name: 'terms' }">{{ t.footer.terms }}</RouterLink>
        <RouterLink :to="{ name: 'privacy' }">{{ t.footer.privacy }}</RouterLink>
      </p>
    </footer>
  </div>
</template>

<style scoped>
.public-layout {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}
.skip {
  position: absolute;
  left: var(--gutter);
  top: -4rem;
  z-index: 1;
  padding: 0.5rem 1rem;
  background: var(--ink);
  color: var(--paper-light);
}
.skip:focus {
  top: 0.5rem;
}
.site-header,
.site-main,
.site-footer {
  width: 100%;
  max-width: calc(var(--content-width) + var(--gutter) * 2);
  margin: 0 auto;
  padding-inline: var(--gutter);
}
.legal-links {
  display: flex;
  gap: 1.25rem;
  font-size: 0.875rem;
}
.site-header {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  padding-block: clamp(0.9rem, 0.5rem + 1vw, 1.5rem) 0.75rem;
}
.brand {
  font-family: var(--font-title);
  font-weight: 700;
  font-size: clamp(1.6rem, 1.2rem + 1.2vw, 2.25rem);
  line-height: 1;
  letter-spacing: 0.04em;
  text-decoration: none;
}
nav {
  display: flex;
  gap: clamp(1rem, 0.5rem + 1.5vw, 2rem);
}
nav a {
  padding: 0.5rem 0;
  font-weight: 700;
  text-decoration: none;
  border-bottom: 3px solid transparent;
}
nav a.router-link-exact-active {
  border-bottom-color: var(--ink);
}
.site-main {
  flex: 1;
}
.site-main:focus {
  outline: none;
}
.site-footer {
  margin-top: var(--space-section);
  padding-block: 2rem 3rem;
  font-size: 0.8125rem;
  color: var(--ink-soft);
}
.catch {
  margin-bottom: 0.5rem;
  font-family: var(--font-title);
  font-size: 1.25rem;
  color: var(--ink);
}
</style>
