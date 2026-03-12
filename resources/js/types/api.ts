export interface AppPingItem {
  id: number
  title: string
  status: 'ready' | 'processing' | 'failed'
  value: number
  random: number
}

export interface FrontendAppProps {
  appName?: string
  csrfToken?: string
  api?: {
    ping?: string
  }
}
