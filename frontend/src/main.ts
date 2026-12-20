import '@fontsource/kaisei-tokumin/700.css'
import '@fontsource/zen-kaku-gothic-new/400.css'
import '@fontsource/zen-kaku-gothic-new/700.css'

import './app/styles/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './app/router'
import { locale } from './shared/i18n'

document.documentElement.lang = locale
if (locale === 'ko') void import('./app/styles/korean.css')

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.mount('#app')
