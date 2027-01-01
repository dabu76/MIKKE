import { createRouter, createWebHistory } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  // 「戻る」では元の位置へ。一覧は KeepAlive で残っているため、描画後すぐに復元できる。
  // 絞り込みの変更（同じ画面でのクエリ変更）では動かさない。
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    if (to.path === from.path) return false
    return { top: 0 }
  },
  routes: [
    // 旅行者向け（認証不要）
    {
      path: '/',
      component: () => import('@/app/layouts/PublicLayout.vue'),
      children: [
        {
          path: '',
          name: 'home',
          component: () => import('@/features/discovery/pages/DiscoveryHomePage.vue'),
        },
        {
          path: 'explore',
          name: 'explore',
          component: () => import('@/features/discovery/pages/ExplorePage.vue'),
        },
        {
          // 以前のアドレス。場所の一覧は「さがす」の地図表示にまとめた。
          path: 'places',
          redirect: { name: 'explore', query: { view: 'map' } },
        },
        {
          path: 'places/:id',
          name: 'place-detail',
          component: () => import('@/features/places/pages/PlaceDetailPage.vue'),
          props: true,
        },
        {
          path: 'contents/:id',
          name: 'content-detail',
          component: () => import('@/features/contents/pages/ContentDetailPage.vue'),
          props: true,
        },
        {
          path: 'terms',
          name: 'terms',
          component: () => import('@/features/legal/pages/LegalPage.vue'),
          props: { kind: 'terms' },
        },
        {
          path: 'privacy',
          name: 'privacy',
          component: () => import('@/features/legal/pages/LegalPage.vue'),
          props: { kind: 'privacy' },
        },
      ],
    },
    // 管理画面
    {
      path: '/admin/login',
      name: 'admin-login',
      component: () => import('@/features/admin/pages/AdminLoginPage.vue'),
    },
    {
      path: '/admin',
      component: () => import('@/app/layouts/AdminLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'admin-dashboard',
          component: () => import('@/features/admin/pages/AdminDashboardPage.vue'),
        },
        {
          path: 'candidates',
          name: 'admin-candidates',
          component: () => import('@/features/admin/pages/AdminCandidatesPage.vue'),
        },
        {
          path: 'place-photos',
          name: 'admin-place-photos',
          component: () => import('@/features/admin/pages/AdminPlacePhotosPage.vue'),
        },
        {
          path: 'contents',
          name: 'admin-contents',
          component: () => import('@/features/admin/pages/AdminContentsPage.vue'),
        },
        {
          path: 'contents/:id',
          name: 'admin-content-edit',
          component: () => import('@/features/admin/pages/AdminContentEditPage.vue'),
          props: true,
        },
        {
          path: 'google-places',
          name: 'admin-google-places',
          component: () => import('@/features/admin/pages/AdminGooglePlacesPage.vue'),
        },
      ],
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/shared/pages/NotFoundPage.vue'),
    },
  ],
})

// 利便性のためのガード。最終的なアクセス可否はLaravel側のPolicy等で必ず判定する。
router.beforeEach(async (to) => {
  if (to.matched.some((record) => record.meta.requiresAuth)) {
    const auth = useAuthStore()
    if (!(await auth.check())) {
      return { name: 'admin-login', query: { redirect: to.fullPath } }
    }
  }
})

export default router
