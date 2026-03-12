<script setup lang="ts">
import type {PageCardProps} from '@bitrix24/b24ui-nuxt'
import axios from 'axios'
import {computed, ref} from 'vue'
import PlayLIcon from '@bitrix24/b24icons-vue/outline/PlayLIcon'
import GitHubIcon from '@bitrix24/b24icons-vue/social/GitHubIcon'
import RocketIcon from '@bitrix24/b24icons-vue/main/RocketIcon'
import PaletteIcon from '@bitrix24/b24icons-vue/outline/PaletteIcon'
import TaskIcon from '@bitrix24/b24icons-vue/button/TaskIcon'
import AppsIcon from '@bitrix24/b24icons-vue/solid/AppsIcon'
import CodeIcon from '@bitrix24/b24icons-vue/common-service/CodeIcon'
import ShieldCheckedIcon from '@bitrix24/b24icons-vue/outline/ShieldCheckedIcon'
import ArrowRightLIcon from '@bitrix24/b24icons-vue/outline/ArrowRightLIcon'
import type {AppPingItem, FrontendAppProps} from '@/types/api'

type AppWindow = Window & {
    vite_vue_js_props?: FrontendAppProps
}

const appProps = typeof window !== 'undefined'
    ? (window as AppWindow).vite_vue_js_props
    : undefined

const apiPingPath = computed(() => appProps?.api?.ping ?? 'api/ping')

const isApiLoading = ref(false)
const apiError = ref('')
const apiResponse = ref<AppPingItem[] | null>(null)

const apiResponseText = computed(() => {
    if (!apiResponse.value) {
        return ''
    }
    return JSON.stringify(apiResponse.value, null, 2)
})

const callCurrentAppApi = async () => {
    isApiLoading.value = true
    apiError.value = ''

    try {
        const {data} = await axios.get<AppPingItem[]>(apiPingPath.value, {
            params: {
                limit: 3,
                status: 'ready'
            }
        })
        apiResponse.value = data
    } catch (error: unknown) {
        apiResponse.value = null
        if (axios.isAxiosError(error)) {
            apiError.value = error.message
        } else {
            apiError.value = 'Unknown request error'
        }
    } finally {
        isApiLoading.value = false
    }
}

const callCurrentAppApiPostValid = async () => {
    isApiLoading.value = true
    apiError.value = ''

    try {
        const {data} = await axios.post<AppPingItem[]>(
            apiPingPath.value,
            {
                limit: 2,
                status: 'processing'
            }
        )
        apiResponse.value = data
    } catch (error: unknown) {
        apiResponse.value = null
        if (axios.isAxiosError(error)) {
            apiError.value = error.message
        } else {
            apiError.value = 'Unknown request error'
        }
    } finally {
        isApiLoading.value = false
    }
}

const callCurrentAppApiPostInvalid = async () => {
    isApiLoading.value = true
    apiError.value = ''

    try {
        const {data} = await axios.post<AppPingItem[]>(
            apiPingPath.value,
            {
                limit: 2,
                status: 'processing'
            },
            {
                headers: {
                    'X-Skip-Csrf': '1'
                }
            }
        )
        apiResponse.value = data
    } catch (error: unknown) {
        apiResponse.value = null
        if (axios.isAxiosError(error)) {
            const responseMessage = (error.response?.data as { message?: string } | undefined)?.message
            apiError.value = responseMessage || error.message
        } else {
            apiError.value = 'Unknown request error'
        }
    } finally {
        isApiLoading.value = false
    }
}


const cards = ref<PageCardProps[]>([
    {
        icon: RocketIcon,
        title: 'Production-ready from day one',
        description: 'Pre-configured with TypeScript, ESLint, Tailwind CSS, and Vite. Focus on building features, not setting up tooling.'
    },
    {
        icon: PaletteIcon,
        title: 'Beautiful by default',
        description: 'Powered by Bitrix24 UI\'s design system with automatic dark mode, consistent spacing, and polished components that look great out of the box.',
        variant: 'tinted-accent-1'
    },
    {
        icon: TaskIcon,
        title: 'Lightning fast',
        description: 'Optimized with Vite\'s blazing fast HMR, automatic code splitting, and tree-shaking. Your users will love the speed.'
    },
    {
        icon: AppsIcon,
        title: '100+ components included',
        description: 'Access Bitrix24 UI\'s comprehensive component library. From forms to navigation, everything is accessible, responsive, and customizable.',
        variant: 'outline-success'
    },
    {
        icon: CodeIcon,
        title: 'Developer experience first',
        description: 'Auto-imports, hot module replacement, TypeScript support, and Vue DevTools integration. Write less boilerplate and ship more features.'
    },
    {
        icon: ShieldCheckedIcon,
        title: 'Built for scale',
        description: 'Modern Vue 3 architecture with Composition API, proper error handling, and security best practices built-in.',
        variant: 'outline-copilot'
    }
])
</script>

<template>
    <div
        class="mt-[96px] py-[96px] sm:py-[128px] lg:py-[160px] flex flex-col items-start sm:items-center justify-center gap-[20px]">
        <ProseH1 class="sm:text-center text-5xl sm:text-8xl font-bold mb-0">
            Vue Starter Template
        </ProseH1>

         <ProseH1 class="sm:text-center text-5xl sm:text-8xl font-bold mb-0">
            Vue Starter Template
        </ProseH1>

        <ProseP class="sm:text-center sm:text-4xl">
            A production-ready starter template powered by Bitrix24 UI. Go from idea to app in minutes.
        </ProseP>

        <div class="mt-2 flex flex-wrap items-start sm:items-center gap-4">
            <B24Button
                label="Get started"
                to="https://bitrix24.github.io/b24ui/docs/getting-started/installation/vue/"
                target="_blank"
                color="air-secondary-accent-2"
                :icon="PlayLIcon"
                size="xl"
            />

            <B24Button
                label="Use this template"
                to="https://github.com/bitrix24/starter-b24ui-vue"
                target="_blank"
                color="air-secondary-accent"
                :icon="GitHubIcon"
                size="xl"
                class="[--ui-btn-icon-space:10px]"
            />

            <B24Button
                label="Open JS route"
                to="/js-routing-demo"
                color="air-boost"
                size="xl"
            />

        </div>
    </div>

    <div class="pt-[96px] sm:pt-[128px] lg:pt-[160px] flex flex-col items-center justify-center gap-[20px]">
        <ProseH2 class="sm:text-center text-3xl sm:text-6xl font-semibold mb-0">
            A full-stack foundation for modern Vue apps
        </ProseH2>

        <ProseP class="sm:text-center sm:text-3xl">
            Build on a robust starting point. This template provides everything you need to create production-ready
            applications with Bitrix24 UI's component system.
        </ProseP>

        <B24PageGrid class="mt-4">
            <B24PageCard
                v-for="(card, index) in cards"
                :key="index"
                v-bind="card"
            />
        </B24PageGrid>
    </div>

    <B24PageCard
        class="my-[96px]"
        variant="outline-accent-2"
        title="Flight API Check"
        description="Request is sent to the current application path without hardcoded domain or app directory."
    >
        <template #footer>
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <B24Button
                        :loading="isApiLoading"
                        label="Run GET request"
                        color="air-boost"
                        @click="callCurrentAppApi"
                    />
                    <B24Button
                        :loading="isApiLoading"
                        label="Run POST request valid"
                        color="air-secondary-accent-2"
                        @click="callCurrentAppApiPostValid"
                    />
                    <B24Button
                        :loading="isApiLoading"
                        label="Run POST request invalid"
                        color="air-secondary-alert"
                        @click="callCurrentAppApiPostInvalid"
                    />
                    <ProseCode>{{ apiPingPath }}</ProseCode>
                </div>

                <ProseP
                    v-if="apiError"
                    class="mb-0 text-red-500"
                >
                    {{ apiError }}
                </ProseP>

                <pre
                    v-else-if="apiResponseText"
                    class="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl p-4 text-sm overflow-x-auto"
                ><code>{{ apiResponseText }}</code></pre>
            </div>
        </template>
    </B24PageCard>

    <B24PageCard
        class="my-[96px]"
        variant="tinted-alt"
        title="Starting a new Vue project?"
        description="Join the community of developers building with Vue and Bitrix UI. Use the ready‑made starter template. Build and ship faster."
        :b24ui="{
      title: 'sm:text-5xl',
      description: 'sm:text-2xl'
    }"
    >
        <template #footer>
            <div class="flex flex-wrap items-center gap-4 mt-2">
                <B24Button
                    label="Start building"
                    to="https://bitrix24.github.io/b24ui/docs/getting-started/installation/vue/"
                    target="_blank"
                    color="air-boost"
                >
                    <template #trailing>
                        <ArrowRightLIcon class="size-6"/>
                    </template>
                </B24Button>

                <B24Link
                    to="https://github.com/bitrix24/starter-b24ui-vue"
                    target="_blank"
                    is-action
                >
                    View on GitHub
                </B24Link>
            </div>
        </template>
    </B24PageCard>
</template>
