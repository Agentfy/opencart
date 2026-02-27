<script setup lang="ts">
import { ref, inject } from 'vue'
import LaunchModal from './LaunchModal.vue'
import type { IAppConfig } from '@/types'

const config = inject<IAppConfig>('config')!
const showModal = ref<boolean>(false)
</script>

<template>
  <div class="text-center" style="padding: 60px 0;">
    <div style="max-width: 600px; margin: 0 auto;">
      <h2 style="margin-bottom: 20px;">{{ config.texts?.text_welcome || 'Welcome to Agentfy' }}</h2>
      <p class="help-block" style="font-size: 16px; margin-bottom: 30px;">
        {{ config.texts?.text_launch || 'Get started with Agentfy by connecting your account. This will set up your AI assistant and enable all features.' }}
      </p>
      <button type="button" class="btn btn-primary btn-lg" @click="showModal = true">
        <i class="fa fa-rocket"></i>
        {{ config.texts?.button_launch || 'Launch Setup' }}
      </button>
    </div>

    <LaunchModal v-model:open="showModal" />
  </div>
</template>
