<script setup lang="ts">
import { ref, inject, watch } from 'vue'
import { useApi } from '#common'
import type { IAppConfig, ITeamData } from '@/types'

interface ITeamForm {
  name: string
  codename: string
}

const props = defineProps<{
  open: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'created', team: ITeamData): void
}>()

const config = inject<IAppConfig>('config')!
const api = useApi()

const form = ref<ITeamForm>({
  name: config.storeName || '',
  codename: ''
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
    const result = await api.createTeam(form.value)

    if (result.error) {
      error.value = Array.isArray(result.error) ? result.error[0] : result.error
    } else if (result.data?.team) {
      emit('created', result.data.team)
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
      codename: ''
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
            <h4 class="modal-title">{{ config.texts?.text_modal_team_title || 'Create Team' }}</h4>
          </div>
          <div class="modal-body">
            <div v-if="error" class="alert alert-danger">{{ error }}</div>

            <div class="form-group">
              <label for="team-name">{{ config.texts?.entry_name || 'Name' }}</label>
              <input
                id="team-name"
                type="text"
                class="form-control"
                v-model="form.name"
              />
            </div>

            <div class="form-group">
              <label for="team-codename">{{ config.texts?.entry_codename || 'Codename' }}</label>
              <input
                id="team-codename"
                type="text"
                class="form-control"
                v-model="form.codename"
              />
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-default" @click="close">
              {{ config.texts?.button_close || 'Close' }}
            </button>
            <button type="button" class="btn btn-primary" :disabled="loading" @click="handleCreate">
              <i v-if="loading" class="fa fa-spinner fa-spin"></i>
              {{ config.texts?.button_create_team || 'Create Team' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
