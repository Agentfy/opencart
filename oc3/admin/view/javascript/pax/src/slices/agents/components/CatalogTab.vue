<script setup lang="ts">
import { ref, inject } from 'vue'
import { useSettingsStore } from '#settings/stores/settings.store'
import { useAgentsStore } from '../stores/agents.store'
import AgentModal from './AgentModal.vue'
import type { IAppConfig, IAgentData } from '@/types'

const config = inject<IAppConfig>('config')!
const settingsStore = useSettingsStore()
const agentsStore = useAgentsStore()

const showAgentModal = ref<boolean>(false)
const showAdminAgentModal = ref<boolean>(false)
const agentSearch = ref<string>(agentsStore.agent.name)
const adminAgentSearch = ref<string>(agentsStore.adminAgent.name)
const modalType = ref<'customer' | 'admin'>('customer')

const openAgentModal = (type: 'customer' | 'admin'): void => {
  modalType.value = type
  if (type === 'customer') {
    showAgentModal.value = true
  } else {
    showAdminAgentModal.value = true
  }
}

const onAgentCreated = (agent: IAgentData): void => {
  if (modalType.value === 'customer') {
    agentSearch.value = agent.name
    settingsStore.updateModuleSetting('agent_id', agent.id)
    agentsStore.setAgent(agent)
    showAgentModal.value = false
  } else {
    adminAgentSearch.value = agent.name
    settingsStore.updateModuleSetting('admin_agent_id', agent.id)
    agentsStore.setAdminAgent(agent)
    showAdminAgentModal.value = false
  }
}
</script>

<template>
  <div>
    <legend>{{ config.texts?.tab_catalog || 'Catalog' }}</legend>
    <p class="help-block" style="margin-bottom: 20px;">
      {{ config.texts?.text_subtitle_agent?.replace('<NAME OF KNOWLEDGE>', config.storeName) || `Configure AI agents for ${config.storeName}` }}
    </p>

    <!-- Customer Agent -->
    <fieldset>
      <legend>{{ config.texts?.text_customer_agent || 'Customer Agent' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_agent || 'Agent' }}</label>
        <div class="col-sm-10">
          <div class="input-group">
            <input type="text" class="form-control" v-model="agentSearch" :placeholder="config.texts?.entry_agent || 'Search agent...'" />
            <span class="input-group-btn">
              <button type="button" class="btn btn-primary" @click="openAgentModal('customer')">
                {{ config.texts?.button_create_agent || 'Create Agent' }}
              </button>
            </span>
          </div>
          <p class="help-block">
            {{ config.texts?.text_customer_agent_help || 'This agent handles customer-facing interactions on your store.' }}
          </p>
        </div>
      </div>
      <div v-if="settingsStore.moduleSettings.agent_id" class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_agent_prompt || 'Agent Prompt' }}</label>
        <div class="col-sm-10">
          <textarea
            class="form-control"
            v-model="agentsStore.agent.prompt"
            rows="8"
            style="font-family: monospace; font-size: 12px;"
          ></textarea>
        </div>
      </div>
    </fieldset>

    <!-- Admin Agent -->
    <fieldset>
      <legend>{{ config.texts?.text_admin_agent || 'Admin Agent' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_admin_agent || 'Admin Agent' }}</label>
        <div class="col-sm-10">
          <div class="input-group">
            <input type="text" class="form-control" v-model="adminAgentSearch" :placeholder="config.texts?.entry_admin_agent || 'Search admin agent...'" />
            <span class="input-group-btn">
              <button type="button" class="btn btn-primary" @click="openAgentModal('admin')">
                {{ config.texts?.button_create_agent || 'Create Agent' }}
              </button>
            </span>
          </div>
          <p class="help-block">
            {{ config.texts?.text_admin_agent_help || 'This agent assists with admin tasks and analytics.' }}
          </p>
        </div>
      </div>
      <div v-if="settingsStore.moduleSettings.admin_agent_id" class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_agent_prompt || 'Agent Prompt' }}</label>
        <div class="col-sm-10">
          <textarea
            class="form-control"
            v-model="agentsStore.adminAgent.prompt"
            rows="8"
            style="font-family: monospace; font-size: 12px;"
          ></textarea>
        </div>
      </div>
    </fieldset>

    <AgentModal
      v-model:open="showAgentModal"
      type="customer"
      @created="onAgentCreated"
    />
    <AgentModal
      v-model:open="showAdminAgentModal"
      type="admin"
      @created="onAgentCreated"
    />
  </div>
</template>
