<script setup lang="ts">
import { ref, inject } from 'vue'
import { useSettingsStore } from '../stores/settings.store'
import { useAgentsStore } from '#agents/stores/agents.store'
import { useApi } from '#common'
import TeamModal from '#agents/components/TeamModal.vue'
import type { IAppConfig, ITeamData } from '@/types'

const config = inject<IAppConfig>('config')!
const settingsStore = useSettingsStore()
const agentsStore = useAgentsStore()
const api = useApi()

const showApiKeyInput = ref<boolean>(false)
const showMcpKeyInput = ref<boolean>(false)
const showTeamModal = ref<boolean>(false)
const teamSearch = ref<string>(agentsStore.team)

const copyToClipboard = async (text: string): Promise<void> => {
  await navigator.clipboard.writeText(text)
  alert('Copied to clipboard!')
}

const generateMcpKey = (): void => {
  const key = 'mcp_' + Array.from(crypto.getRandomValues(new Uint8Array(32)))
    .map(b => b.toString(16).padStart(2, '0'))
    .join('')
  settingsStore.updateModuleSetting('mcp_api_key', key)
  showMcpKeyInput.value = true
}

const fetchMcpKey = async (): Promise<void> => {
  const result = await api.getMcpApiKey()
  if (result.data?.mcp_api_key) {
    await navigator.clipboard.writeText(result.data.mcp_api_key)
    alert('MCP API Key copied to clipboard!')
  }
}

const onTeamCreated = (team: ITeamData): void => {
  teamSearch.value = team.name
  settingsStore.updateModuleSetting('team_id', team.id)
  showTeamModal.value = false
}
</script>

<template>
  <div>
    <!-- API Key Section -->
    <fieldset>
      <legend>{{ config.texts?.entry_api_key || 'API Key' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_api_key || 'API Key' }}</label>
        <div class="col-sm-10">
          <div v-if="settingsStore.apiKeyIsSet && !showApiKeyInput" class="input-group">
            <input type="text" class="form-control" :value="settingsStore.apiKeyMasked" readonly />
            <span class="input-group-btn">
              <button type="button" class="btn btn-default" @click="showApiKeyInput = true">
                {{ config.texts?.button_change_key || 'Change' }}
              </button>
            </span>
          </div>
          <input
            v-else
            type="text"
            class="form-control"
            v-model="settingsStore.moduleSettings.api_key"
            :placeholder="config.texts?.entry_api_key || 'Enter API Key'"
          />
          <div class="alert alert-warning" style="margin-top: 10px;">
            {{ config.texts?.text_api_key || 'Keep your API key secure. Do not share it publicly.' }}
          </div>
        </div>
      </div>
    </fieldset>

    <!-- API URL -->
    <fieldset>
      <legend>{{ config.texts?.entry_api_url || 'API URL' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_api_url || 'API URL' }}</label>
        <div class="col-sm-10">
          <input type="text" class="form-control" v-model="settingsStore.moduleSettings.api_url" />
        </div>
      </div>
    </fieldset>

    <!-- MCP API Key Section -->
    <fieldset>
      <legend>{{ config.texts?.entry_mcp_api_key || 'MCP API Key' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_mcp_api_key || 'MCP API Key' }}</label>
        <div class="col-sm-10">
          <div v-if="settingsStore.mcpApiKeyIsSet && !showMcpKeyInput" class="input-group">
            <input type="text" class="form-control" :value="settingsStore.mcpApiKeyMasked" readonly />
            <span class="input-group-btn">
              <button type="button" class="btn btn-default" @click="fetchMcpKey" title="Copy">
                <i class="fa fa-copy"></i>
              </button>
              <button type="button" class="btn btn-default" @click="generateMcpKey">
                <i class="fa fa-refresh"></i> {{ config.texts?.button_generate_key || 'Generate' }}
              </button>
            </span>
          </div>
          <div v-else class="input-group">
            <input type="text" class="form-control" v-model="settingsStore.moduleSettings.mcp_api_key" readonly />
            <span class="input-group-btn">
              <button type="button" class="btn btn-default" @click="copyToClipboard(settingsStore.moduleSettings.mcp_api_key)" title="Copy">
                <i class="fa fa-copy"></i>
              </button>
              <button type="button" class="btn btn-default" @click="generateMcpKey">
                <i class="fa fa-refresh"></i> {{ config.texts?.button_generate_key || 'Generate' }}
              </button>
            </span>
          </div>
          <p class="help-block">{{ config.texts?.text_mcp_api_key_help || 'Used for MCP server authentication' }}</p>
        </div>
      </div>
    </fieldset>

    <!-- MCP Endpoints -->
    <fieldset>
      <legend>{{ config.texts?.text_mcp_endpoint || 'MCP Endpoints' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.text_mcp_endpoint || 'Admin Endpoint' }}</label>
        <div class="col-sm-10">
          <div class="input-group">
            <input type="text" class="form-control" :value="settingsStore.mcpAdminUrl" readonly />
            <span class="input-group-btn">
              <button type="button" class="btn btn-default" @click="copyToClipboard(settingsStore.mcpAdminUrl)" title="Copy">
                <i class="fa fa-copy"></i>
              </button>
            </span>
          </div>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.text_mcp_customer_endpoint || 'Customer Endpoint' }}</label>
        <div class="col-sm-10">
          <div class="input-group">
            <input type="text" class="form-control" :value="settingsStore.mcpCustomerUrl" readonly />
            <span class="input-group-btn">
              <button type="button" class="btn btn-default" @click="copyToClipboard(settingsStore.mcpCustomerUrl)" title="Copy">
                <i class="fa fa-copy"></i>
              </button>
            </span>
          </div>
        </div>
      </div>
    </fieldset>

    <!-- Team -->
    <fieldset>
      <legend>{{ config.texts?.entry_team || 'Team' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_team || 'Team' }}</label>
        <div class="col-sm-10">
          <div class="input-group">
            <input type="text" class="form-control" v-model="teamSearch" :placeholder="config.texts?.entry_team || 'Search team...'" />
            <span class="input-group-btn">
              <button type="button" class="btn btn-primary" @click="showTeamModal = true">
                {{ config.texts?.button_create_team || 'Create Team' }}
              </button>
            </span>
          </div>
        </div>
      </div>
    </fieldset>

    <!-- Settings -->
    <fieldset>
      <legend>{{ config.texts?.tab_general || 'Settings' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_topseller_count || 'Topseller Count' }}</label>
        <div class="col-sm-10">
          <input type="number" class="form-control" v-model="settingsStore.moduleSettings.topseller_count" />
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_bestseller_count || 'Bestseller Count' }}</label>
        <div class="col-sm-10">
          <input type="number" class="form-control" v-model="settingsStore.moduleSettings.bestseller_count" />
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_status || 'Status' }}</label>
        <div class="col-sm-10">
          <select class="form-control" v-model="settingsStore.status">
            <option value="1">{{ config.texts?.text_enabled || 'Enabled' }}</option>
            <option value="0">{{ config.texts?.text_disabled || 'Disabled' }}</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_index_out_of_stock || 'Index Out of Stock' }}</label>
        <div class="col-sm-10">
          <select class="form-control" v-model="settingsStore.moduleSettings.index_out_of_stock">
            <option value="1">{{ config.texts?.text_enabled || 'Enabled' }}</option>
            <option value="0">{{ config.texts?.text_disabled || 'Disabled' }}</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_index_disabled_products || 'Index Disabled Products' }}</label>
        <div class="col-sm-10">
          <select class="form-control" v-model="settingsStore.moduleSettings.index_disabled_products">
            <option value="1">{{ config.texts?.text_enabled || 'Enabled' }}</option>
            <option value="0">{{ config.texts?.text_disabled || 'Disabled' }}</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_admin_only_access || 'Admin Only Access' }}</label>
        <div class="col-sm-10">
          <select class="form-control" v-model="settingsStore.moduleSettings.admin_only_access">
            <option value="1">{{ config.texts?.text_enabled || 'Enabled' }}</option>
            <option value="0">{{ config.texts?.text_disabled || 'Disabled' }}</option>
          </select>
        </div>
      </div>
    </fieldset>

    <!-- Templates -->
    <fieldset>
      <legend>{{ config.texts?.entry_product_template || 'Templates' }}</legend>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_product_template || 'Product Template' }}</label>
        <div class="col-sm-10">
          <textarea class="form-control" v-model="settingsStore.moduleSettings.product_template" rows="10" style="font-family: monospace; font-size: 12px;"></textarea>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_category_template || 'Category Template' }}</label>
        <div class="col-sm-10">
          <textarea class="form-control" v-model="settingsStore.moduleSettings.category_template" rows="10" style="font-family: monospace; font-size: 12px;"></textarea>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label">{{ config.texts?.entry_manufacturer_template || 'Manufacturer Template' }}</label>
        <div class="col-sm-10">
          <textarea class="form-control" v-model="settingsStore.moduleSettings.manufacturer_template" rows="10" style="font-family: monospace; font-size: 12px;"></textarea>
        </div>
      </div>
      <div class="alert alert-warning">
        {{ config.texts?.text_empty_template || 'Templates define how data is formatted for AI indexing.' }}
      </div>
    </fieldset>

    <TeamModal v-model:open="showTeamModal" @created="onTeamCreated" />
  </div>
</template>
