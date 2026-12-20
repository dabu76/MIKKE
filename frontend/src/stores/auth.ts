import { ref } from 'vue'
import { defineStore } from 'pinia'

import { fetchAdmin, login as requestLogin, logout as requestLogout } from '@/shared/api/admin'
import type { AdminProfile } from '@/shared/types/api'

/**
 * 管理者の認証状態。実体はサーバーのセッション（HttpOnly Cookie）で、ここには表示用の情報だけを持つ。
 * 画面側の判定は利便性のためで、最終的な可否は必ずLaravel側で判定する。
 */
export const useAuthStore = defineStore('auth', () => {
  const user = ref<AdminProfile | null>(null)

  /** ログイン中か確かめる。再読み込みの後も、サーバーのセッションが有効なら続けて使える。 */
  async function check(): Promise<boolean> {
    if (user.value) return true
    try {
      user.value = await fetchAdmin()
    } catch {
      // 確認できないときは未ログインとして扱い、ログイン画面へ送る。
    }
    return user.value !== null
  }

  async function login(email: string, password: string): Promise<void> {
    user.value = await requestLogin(email, password)
  }

  async function logout(): Promise<void> {
    await requestLogout()
    user.value = null
  }

  return { user, check, login, logout }
})
