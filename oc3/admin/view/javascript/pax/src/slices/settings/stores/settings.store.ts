import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type {
  IAppConfig,
  IModuleSettings,
  IDisplaySettings,
  ILanguage
} from '@/types'

const defaultModuleSettings: IModuleSettings = {
  api_key: '',
  api_url: 'https://api.agentfy.ai',
  mcp_api_key: '',
  team_id: '',
  agent_id: '',
  admin_agent_id: '',
  topseller_count: 10,
  bestseller_count: 10,
  index_out_of_stock: 0,
  index_disabled_products: 0,
  admin_only_access: 0,
  product_template: '',
  category_template: '',
  manufacturer_template: ''
}

const defaultDisplaySettings: IDisplaySettings = {
  welcomeMessage: {},
  button: {
    title: 'Chat',
    icon: 'message-circle',
    color: '#3b82f6',
    size: 'md',
    type: 'rounded',
    shadow: 'md',
    animation: 'none',
    position: { left: '', top: '', right: '20px', bottom: '20px' }
  }
}

export const useSettingsStore = defineStore('settings', () => {
  // State
  const moduleSettings = ref<IModuleSettings>({ ...defaultModuleSettings })
  const displaySettings = ref<IDisplaySettings>({ ...defaultDisplaySettings })
  const status = ref<number>(0)
  const apiKeyIsSet = ref<boolean>(false)
  const mcpApiKeyIsSet = ref<boolean>(false)
  const apiKeyMasked = ref<string>('')
  const mcpApiKeyMasked = ref<string>('')
  const mcpAdminUrl = ref<string>('')
  const mcpCustomerUrl = ref<string>('')
  const storeName = ref<string>('')
  const languages = ref<ILanguage[]>([])
  const texts = ref<Record<string, string>>({})
  const loading = ref<boolean>(false)
  const error = ref<string | null>(null)
  const success = ref<string | null>(null)

  // Getters
  const isApiConfigured = computed<boolean>(() => apiKeyIsSet.value)

  // Actions
  function init(config: IAppConfig): void {
    if (config.settings) {
      moduleSettings.value = { ...defaultModuleSettings, ...config.settings }
    }
    if (config.display) {
      displaySettings.value = {
        ...defaultDisplaySettings,
        ...config.display,
        button: { ...defaultDisplaySettings.button, ...config.display.button }
      }
    }
    apiKeyIsSet.value = config.apiKeyIsSet || false
    mcpApiKeyIsSet.value = config.mcpApiKeyIsSet || false
    apiKeyMasked.value = config.apiKeyMasked || ''
    mcpApiKeyMasked.value = config.mcpApiKeyMasked || ''
    mcpAdminUrl.value = config.mcpAdminUrl || ''
    mcpCustomerUrl.value = config.mcpCustomerUrl || ''
    storeName.value = config.storeName || ''
    languages.value = config.languages || []
    texts.value = config.texts || {}
    status.value = config.status || 0
  }

  function updateModuleSetting<K extends keyof IModuleSettings>(
    key: K,
    value: IModuleSettings[K]
  ): void {
    moduleSettings.value[key] = value
  }

  function updateDisplaySetting(path: string, value: unknown): void {
    const keys = path.split('.')
    let obj: Record<string, unknown> = displaySettings.value as Record<string, unknown>
    for (let i = 0; i < keys.length - 1; i++) {
      obj = obj[keys[i]] as Record<string, unknown>
    }
    obj[keys[keys.length - 1]] = value
  }

  function setLoading(val: boolean): void {
    loading.value = val
  }

  function setError(msg: string | null): void {
    error.value = msg
    success.value = null
  }

  function setSuccess(msg: string | null): void {
    success.value = msg
    error.value = null
  }

  function clearMessages(): void {
    error.value = null
    success.value = null
  }

  return {
    // State
    moduleSettings,
    displaySettings,
    status,
    apiKeyIsSet,
    mcpApiKeyIsSet,
    apiKeyMasked,
    mcpApiKeyMasked,
    mcpAdminUrl,
    mcpCustomerUrl,
    storeName,
    languages,
    texts,
    loading,
    error,
    success,
    // Getters
    isApiConfigured,
    // Actions
    init,
    updateModuleSetting,
    updateDisplaySetting,
    setLoading,
    setError,
    setSuccess,
    clearMessages
  }
})
