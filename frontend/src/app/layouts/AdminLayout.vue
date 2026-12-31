<script setup lang="ts">
import { RouterLink, RouterView, useRouter } from 'vue-router'

import { t } from '@/shared/i18n'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

async function logout() {
  try {
    await auth.logout()
  } catch {
    // セッションがすでに切れているときも、読み直してサーバーの状態に合わせる。
    window.location.assign('/admin/login')
    return
  }
  await router.replace({ name: 'admin-login' })
}
</script>

<template>
  <div class="admin-layout">
    <header class="admin-header">
      <RouterLink to="/admin" class="brand">MIKKE {{ t.admin.label }}</RouterLink>
      <div class="actions">
        <span v-if="auth.user" class="account">{{ auth.user.email }}</span>
        <RouterLink to="/">{{ t.admin.viewSite }}</RouterLink>
        <button type="button" @click="logout">{{ t.admin.logout }}</button>
      </div>
    </header>
    <main class="admin-main">
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.admin-header {
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem 1.5rem;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem var(--gutter);
  border-bottom: 1.5px solid var(--ink);
}
.brand {
  font-family: var(--font-title);
  font-weight: 700;
  font-size: 1.25rem;
  text-decoration: none;
}
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0 1.25rem;
  align-items: center;
  font-size: 0.9375rem;
}
.account {
  color: var(--ink-soft);
}
.actions button {
  min-height: 2.75rem;
  padding: 0;
  border: 0;
  background: none;
  text-decoration: underline;
  text-underline-offset: 0.2em;
}
.admin-main {
  max-width: calc(var(--content-width) + var(--gutter) * 2);
  margin: 0 auto;
  padding: clamp(1.25rem, 2vw, 2.5rem) var(--gutter);
}
</style>
