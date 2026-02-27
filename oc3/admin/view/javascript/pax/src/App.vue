<script setup lang="ts">
import { ref, computed, inject, onMounted } from 'vue'
import { useSettingsStore } from '#settings'
import { useSourcesStore } from '#sources'
import { useAgentsStore } from '#agents'
import { QuickLaunchTab } from '#launch'
import { SourcesTab } from '#sources'
import { ChatTab } from '#chat'
import { CatalogTab } from '#agents'
import { DisplayTab } from '#display'
import { GeneralTab } from '#settings'
import { useApi } from '#common'
import type { IAppConfig } from '@/types'

interface ITab {
  id: string
  label: string
}

const config = inject<IAppConfig>('config')!
const settingsStore = useSettingsStore()
const sourcesStore = useSourcesStore()
const agentsStore = useAgentsStore()
const api = useApi()

const activeTab = ref<string>('launch')
const saving = ref<boolean>(false)
const successMessage = ref<string | null>(null)
const errorMessage = ref<string | null>(null)

const tabs = computed<ITab[]>(() => {
  if (!settingsStore.apiKeyIsSet) {
    return [
      { id: 'launch', label: config.texts?.tab_launch || 'Quick Launch' },
      { id: 'general', label: config.texts?.tab_general || 'General' }
    ]
  }
  return [
    { id: 'sources', label: config.texts?.tab_sources || 'Sources' },
    { id: 'chat', label: config.texts?.tab_chat || 'AI Chat' },
    { id: 'catalog', label: config.texts?.tab_catalog || 'Agent' },
    { id: 'display', label: config.texts?.tab_display || 'Display' },
    { id: 'general', label: config.texts?.tab_general || 'General' }
  ]
})

const handleSave = async (): Promise<void> => {
  saving.value = true
  successMessage.value = null
  errorMessage.value = null

  try {
    // Build form data
    const formData = new FormData()

    // Module settings
    const moduleSettings = settingsStore.moduleSettings
    Object.entries(moduleSettings).forEach(([key, value]) => {
      formData.append(`module_agentfy_setting[${key}]`, String(value))
    })

    // Display settings
    const displaySettings = settingsStore.displaySettings

    // Welcome messages
    Object.entries(displaySettings.welcomeMessage).forEach(([langId, msg]) => {
      formData.append(`module_agentfy_display[welcomeMessage][${langId}]`, String(msg))
    })

    // Button settings
    const button = displaySettings.button
    formData.append('module_agentfy_display[button][title]', button.title)
    formData.append('module_agentfy_display[button][icon]', button.icon)
    formData.append('module_agentfy_display[button][color]', button.color)
    formData.append('module_agentfy_display[button][size]', button.size)
    formData.append('module_agentfy_display[button][type]', button.type)
    formData.append('module_agentfy_display[button][shadow]', button.shadow)
    formData.append('module_agentfy_display[button][animation]', button.animation)
    formData.append('module_agentfy_display[button][position][left]', button.position.left)
    formData.append('module_agentfy_display[button][position][top]', button.position.top)
    formData.append('module_agentfy_display[button][position][right]', button.position.right)
    formData.append('module_agentfy_display[button][position][bottom]', button.position.bottom)

    // Status
    formData.append('module_agentfy_status', String(settingsStore.status))

    // Agent prompts
    if (agentsStore.agent.id) {
      formData.append('agent_prompt', agentsStore.agent.prompt)
    }
    if (agentsStore.adminAgent.id) {
      formData.append('admin_agent_prompt', agentsStore.adminAgent.prompt)
    }

    const result = await api.save(formData)

    if (result.error) {
      errorMessage.value = Array.isArray(result.error) ? result.error.join(', ') : result.error
    } else {
      successMessage.value = config.texts?.text_success || 'Settings saved successfully!'
      // Scroll to top to show message
      window.scrollTo({ top: 0, behavior: 'smooth' })
    }
  } catch (e) {
    errorMessage.value = (e as Error).message
  } finally {
    saving.value = false
  }
}

const handleCancel = (): void => {
  window.location.href = config.cancelUrl
}

const dismissSuccess = (): void => {
  successMessage.value = null
}

const dismissError = (): void => {
  errorMessage.value = null
}

onMounted(() => {
  settingsStore.init(config)
  sourcesStore.init(config.sources)
  agentsStore.init(config)

  // Set active tab after stores are initialized
  activeTab.value = settingsStore.apiKeyIsSet ? 'sources' : 'launch'
})
</script>

<template>
  <div class="agentfy-app">
    <!-- Page Header -->
    <div class="page-header">
      <div class="container-fluid">
        <div class="form-inline pull-right">
          <a
            v-if="config.docsUrl"
            :href="config.docsUrl"
            class="btn btn-default"
            target="_blank"
          >
            {{ config.texts?.entry_docs || 'Docs' }}
          </a>
          <button
            type="button"
            class="btn btn-primary"
            :disabled="saving"
            @click="handleSave"
            data-toggle="tooltip"
            :title="config.texts?.button_save || 'Save'"
          >
            <i :class="saving ? 'fa fa-spinner fa-spin' : 'fa fa-save'"></i>
          </button>
          <a
            :href="config.cancelUrl"
            class="btn btn-default"
            data-toggle="tooltip"
            :title="config.texts?.button_cancel || 'Cancel'"
            @click.prevent="handleCancel"
          >
            <i class="fa fa-reply"></i>
          </a>
        </div>
        <h1>{{ config.headingTitle || 'Agentfy' }} {{ config.version }}</h1>
        <ul class="breadcrumb">
          <li v-for="(breadcrumb, index) in config.breadcrumbs" :key="index">
            <a :href="breadcrumb.href">{{ breadcrumb.text }}</a>
          </li>
        </ul>
      </div>
    </div>

    <!-- Content -->
    <div class="container-fluid form-horizontal">
      <!-- Success Alert -->
      <div v-if="successMessage" class="alert alert-success alert-dismissible">
        <i class="fa fa-check-circle"></i>
        {{ successMessage }}
        <button type="button" class="close" @click="dismissSuccess">&times;</button>
      </div>

      <!-- Error Alert -->
      <div v-if="errorMessage" class="alert alert-danger alert-dismissible">
        <i class="fa fa-exclamation-circle"></i>
        {{ errorMessage }}
        <button type="button" class="close" @click="dismissError">&times;</button>
      </div>

      <!-- Panel wrapper -->
      <div class="panel panel-default">
        <div class="panel-heading">
          <h3 class="panel-title"><i class="fa fa-pencil"></i> {{ config.texts?.text_edit || 'Edit' }}</h3>
        </div>
        <div class="panel-body">
          <!-- Nav tabs -->
          <ul class="nav nav-tabs">
            <li
              v-for="tab in tabs"
              :key="tab.id"
              :class="{ active: activeTab === tab.id }"
            >
              <a @click.prevent="activeTab = tab.id">{{ tab.label }}</a>
            </li>
          </ul>

          <!-- Tab content -->
          <div class="tab-content">
            <div v-if="activeTab === 'launch'" class="tab-pane active">
              <QuickLaunchTab />
            </div>

            <div v-if="activeTab === 'sources'" class="tab-pane active">
              <SourcesTab />
            </div>

            <div v-if="activeTab === 'chat'" class="tab-pane active">
              <ChatTab />
            </div>

            <div v-if="activeTab === 'catalog'" class="tab-pane active">
              <CatalogTab />
            </div>

            <div v-if="activeTab === 'display'" class="tab-pane active">
              <DisplayTab />
            </div>

            <div v-if="activeTab === 'general'" class="tab-pane active">
              <GeneralTab />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style lang="scss">
.agentfy-app {
    .nav-tabs {
        a {
            cursor: pointer;
        }
    }
}
/* Source cards - OpenCart style */
.agentfy-app .source-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
    margin-bottom: 15px;
}

.agentfy-app .source-card:hover {
    border-color: #337ab7;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.agentfy-app .source-card .icon {
    font-size: 48px;
    color: #337ab7;
    margin-bottom: 10px;
}

.agentfy-app .source-card .title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 5px;
}

.agentfy-app .source-card .status {
    font-size: 12px;
    padding: 2px 8px;
    border-radius: 3px;
    display: inline-block;
}

.agentfy-app .source-card .status.indexed {
    background: #dff0d8;
    color: #3c763d;
}

.agentfy-app .source-card .status.not-indexed {
    background: #d9edf7;
    color: #31708f;
}

.agentfy-app .source-card .status.indexing {
    background: #fcf8e3;
    color: #8a6d3b;
}

.agentfy-app .source-card .status.failed {
    background: #f2dede;
    color: #a94442;
}
</style>
