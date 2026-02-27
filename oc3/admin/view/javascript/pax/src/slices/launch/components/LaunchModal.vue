<script setup lang="ts">
import { ref, inject, watch } from 'vue'
import { useApi } from '#common'
import type { IAppConfig } from '@/types'

interface ILaunchForm {
  email: string
  password: string
  prompt: string
}

const props = defineProps<{
  open: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
}>()

const config = inject<IAppConfig>('config')!
const api = useApi()

const form = ref<ILaunchForm>({
  email: '',
  password: '',
  prompt: config.texts?.prompt || ''
})

const loading = ref<boolean>(false)
const errors = ref<string[]>([])

const close = (): void => {
  emit('update:open', false)
}

const handleLaunch = async (): Promise<void> => {
  errors.value = []
  loading.value = true

  try {
    const result = await api.launch(form.value)

    if (result.error) {
      errors.value = Array.isArray(result.error) ? result.error : [result.error]
    } else {
      window.location.reload()
    }
  } catch (e) {
    errors.value = [(e as Error).message]
  } finally {
    loading.value = false
  }
}

watch(() => props.open, (val) => {
  if (val) {
    form.value = {
      email: '',
      password: '',
      prompt: config.texts?.prompt || ''
    }
    errors.value = []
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
            <h4 class="modal-title">{{ config.texts?.text_modal_login_title || 'Launch Agentfy' }}</h4>
          </div>
          <div class="modal-body">
            <div v-for="(error, index) in errors" :key="index" class="alert alert-danger">
              {{ error }}
            </div>

            <div class="form-group">
              <label for="launch-email">{{ config.texts?.entry_email || 'Email' }}</label>
              <input
                id="launch-email"
                type="email"
                class="form-control"
                v-model="form.email"
              />
            </div>

            <div class="form-group">
              <label for="launch-password">{{ config.texts?.entry_password || 'Password' }}</label>
              <input
                id="launch-password"
                type="password"
                class="form-control"
                v-model="form.password"
              />
            </div>

            <div class="form-group">
              <label for="launch-prompt">{{ config.texts?.entry_prompt || 'Agent Prompt' }}</label>
              <textarea
                id="launch-prompt"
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
            <button type="button" class="btn btn-primary" :disabled="loading" @click="handleLaunch">
              <i v-if="loading" class="fa fa-spinner fa-spin"></i>
              {{ config.texts?.button_launch || 'Launch' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
