<script setup lang="ts">
import { onMounted, ref, useTemplateRef } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { ApiError } from '@/shared/api/client'
import { usePageTitle } from '@/shared/composables/usePageTitle'
import { t } from '@/shared/i18n'
import { useAuthStore } from '@/stores/auth'

usePageTitle(t.admin.loginTitle)

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const email = ref('')
const password = ref('')
const submitting = ref(false)
const error = ref<string | null>(null)
const passwordInput = useTemplateRef<HTMLInputElement>('passwordInput')

/** 外部のアドレスへ飛ばされないよう、管理画面の中だけを戻り先にする。 */
function destination(): string {
  const target = route.query.redirect
  return typeof target === 'string' && /^\/admin(?:[/?#]|$)/.test(target) ? target : '/admin'
}

onMounted(async () => {
  // ログイン済みなら入力を省く。CSRF用のCookieも、この確認で受け取る。
  if (await auth.check()) await router.replace(destination())
})

function messageFor(reason: unknown): string {
  const status = reason instanceof ApiError ? reason.status : 0
  if (status === 401 || status === 422) return t.admin.wrongCredentials
  return status === 429 ? t.admin.tooManyAttempts : t.admin.loginFailed
}

async function submit() {
  submitting.value = true
  error.value = null
  try {
    await auth.login(email.value, password.value)
    await router.replace(destination())
  } catch (reason) {
    error.value = messageFor(reason)
    password.value = ''
    passwordInput.value?.focus()
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="login">
    <h1>{{ t.admin.loginTitle }}</h1>
    <form @submit.prevent="submit">
      <label for="email">{{ t.admin.email }}</label>
      <input id="email" v-model="email" type="email" autocomplete="username" required maxlength="255" />
      <label for="password">{{ t.admin.password }}</label>
      <input
        id="password"
        ref="passwordInput"
        v-model="password"
        type="password"
        autocomplete="current-password"
        required
        maxlength="255"
      />
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <button type="submit" class="button solid" :disabled="submitting">
        {{ submitting ? t.admin.loggingIn : t.admin.login }}
      </button>
    </form>
  </main>
</template>

<style scoped>
.login {
  max-width: 26rem;
  margin: 0 auto;
  padding: 18vh 1.25rem 3rem;
}
h1 {
  font-size: 2rem;
}
form {
  display: grid;
  margin-top: 1.5rem;
}
label {
  margin-bottom: 0.25rem;
  font-weight: 700;
}
input {
  min-width: 0;
  margin-bottom: 1.1rem;
  padding: 0.55rem 0.9rem;
  border: 1.5px solid var(--ink);
  border-radius: 0;
  background: var(--paper-light);
}
.error {
  margin-bottom: 1.1rem;
  color: var(--danger);
}
</style>
