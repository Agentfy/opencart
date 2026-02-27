<script setup lang="ts">
import { ref, inject, watch } from 'vue'
import { useApi } from '#common'
import type { IAppConfig, IAgentData } from '@/types'

interface IAgentForm {
  name: string
  prompt: string
}

const props = defineProps<{
  open: boolean
  type: 'customer' | 'admin'
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'created', agent: IAgentData): void
}>()

const config = inject<IAppConfig>('config')!
const api = useApi()

const form = ref<IAgentForm>({
  name: config.storeName || '',
  prompt: config.texts?.prompt || ''
})

const loading = ref<boolean>(false)
const error = ref<string | null>(null)

const close = (): void => {
  emit('update:open', false)
}

const handleCreate = async (): Promise<void> => {
  error.value = null
  loading.value = true

  try {
    const result = await api.createAgent(form.value)

    if (result.error) {
      error.value = Array.isArray(result.error) ? result.error[0] : result.error
    } else if (result.data?.agent) {
      emit('created', result.data.agent)
      close()
    }
  } catch (e) {
    error.value = (e as Error).message
  } finally {
    loading.value = false
  }
}

watch(() => props.open, (val) => {
  if (val) {
    form.value = {
      name: config.storeName || '',
      prompt: config.texts?.prompt || ''
    }
    error.value = null
  }
})
</script>

<template>
  <div v-if="open">
    <div class="modal-backdrop"></div>
    <div class="modal" style="display: block;" @click.self="close">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" @click="close">&times;</button>
            <h4 class="modal-title">{{ config.texts?.text_modal_title || 'Create Agent' }}</h4>
          </div>
          <div class="modal-body">
            <div v-if="error" class="alert alert-danger">{{ error }}</div>

            <div class="form-group">
              <label for="agent-name">{{ config.texts?.entry_name || 'Name' }}</label>
              <input
                id="agent-name"
                type="text"
                class="form-control"
                v-model="form.name"
              />
            </div>

            <div class="form-group">
              <label for="agent-prompt">{{ config.texts?.entry_prompt || 'Prompt' }}</label>
              <textarea
                id="agent-prompt"
                class="form-control"
                v-model="form.prompt"
                rows="8"
              ></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-default" @click="close">
              {{ config.texts?.button_close || 'Close' }}
            </button>
            <button type="button" class="btn btn-primary" :disabled="loading" @click="handleCreate">
              <i v-if="loading" class="fa fa-spinner fa-spin"></i>
              {{ config.texts?.button_create_agent || 'Create Agent' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
