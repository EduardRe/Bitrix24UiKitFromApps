import '../css/main.css'

import {createApp} from 'vue'
import {createRouter, createWebHashHistory, createWebHistory} from 'vue-router'
import b24UiPlugin from '@bitrix24/b24ui-nuxt/vue-plugin'
import axios from 'axios'

import App from './App.vue'
import type {FrontendAppProps} from './types/api'

type AppWindow = Window & {
    vite_vue_js_props?: FrontendAppProps
}

const app = createApp(App)

const normalizeBasePath = (base: string): string => {
    if (!base) {
        return '/'
    }

    return base.endsWith('/') ? base : `${base}/`
}

const resolveBasePath = (): string => {
    const envBase = (import.meta.env as ImportMetaEnv & { APP_BASE_URL?: string }).APP_BASE_URL
    if (envBase && envBase !== '/') {
        return normalizeBasePath(envBase)
    }

    if (typeof window === 'undefined') {
        return '/'
    }

    return normalizeBasePath(window.location.pathname)
}

const appProps = typeof window !== 'undefined'
    ? (window as AppWindow).vite_vue_js_props
    : undefined
const basePath = resolveBasePath()

const csrfToken = appProps?.csrfToken ?? ''

axios.defaults.headers.common.Accept = 'application/json'
if (csrfToken) {
    axios.defaults.headers.common['X-CSRF-Token'] = csrfToken
}

axios.interceptors.request.use((config) => {
    const headers = config.headers as any
    const skipCsrf =
        headers?.get?.('X-Skip-Csrf') === '1' ||
        headers?.get?.('x-skip-csrf') === '1' ||
        headers?.['X-Skip-Csrf'] === '1' ||
        headers?.['x-skip-csrf'] === '1'

    if (skipCsrf) {
        if (headers?.delete) {
            headers.delete('X-Skip-Csrf')
            headers.delete('x-skip-csrf')
            headers.delete('X-CSRF-Token')
            headers.delete('x-csrf-token')
        } else if (headers) {
            delete headers['X-Skip-Csrf']
            delete headers['x-skip-csrf']
            delete headers['X-CSRF-Token']
            delete headers['x-csrf-token']
        }

        return config
    }

    if (csrfToken) {
        if (headers?.set) {
            headers.set('X-CSRF-Token', csrfToken)
        } else {
            config.headers = {
                ...(headers ?? {}),
                'X-CSRF-Token': csrfToken
            }
        }
    }

    return config
})

const routerMode = (import.meta.env.VITE_ROUTER_MODE || 'hash').toLowerCase()
const history = routerMode === 'history'
    ? createWebHistory(basePath)
    : createWebHashHistory(basePath)

app.use(createRouter({
    routes: [
        {path: '/', component: () => import('./pages/index.vue')},
        {path: '/js-routing-demo', component: () => import('./pages/js-routing-demo.vue')}
    ],
    history
}))

app.use(b24UiPlugin)

app.mount('#app')
