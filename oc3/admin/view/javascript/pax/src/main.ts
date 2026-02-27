import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
// import './assets/main.css'
import type { IAppConfig } from './types'

declare global {
  interface Window {
    AGENTFY_CONFIG?: IAppConfig
  }
}

const config: IAppConfig = window.AGENTFY_CONFIG || {} as IAppConfig

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)

// Provide global config
app.provide('config', config)

app.mount('#agentfy-app')
