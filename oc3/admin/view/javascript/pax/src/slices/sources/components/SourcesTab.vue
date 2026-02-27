<script setup lang="ts">
import { inject, onMounted } from 'vue'
import { useSourcesStore } from '../stores/sources.store'
import { useApi } from '#common'
import type { IAppConfig, SourceStatusTypes } from '@/types'

const config = inject<IAppConfig>('config')!
const sourcesStore = useSourcesStore()
const api = useApi()

const getStatusClass = (status: SourceStatusTypes | string): string => {
  const map: Record<string, string> = {
    indexed: 'indexed',
    indexing: 'indexing',
    pending: 'indexing',
    queued: 'indexing',
    summarizing: 'indexing',
    failed: 'failed',
    not_found: 'failed',
    index_stopped: 'failed',
    not_indexed: 'not-indexed'
  }
  return map[status] || 'not-indexed'
}

const openSource = (code: string): void => {
  const url = api.buildUrl('extension/module/agentfy/createSource', { type: code })
  window.location.href = url
}

onMounted(() => {
  if (config.sources) {
    sourcesStore.init(config.sources)
  }
})
</script>

<template>
  <div>
    <legend>{{ config.texts?.text_sources || 'Knowledge Sources' }}</legend>
    <p class="help-block" style="margin-bottom: 20px;">
      {{ config.texts?.text_subtitle_sources?.replace('<NAME OF STORE>', config.storeName) || `Manage the knowledge sources for ${config.storeName}` }}
    </p>

    <div class="row">
      <div
        v-for="source in sourcesStore.sources"
        :key="source.code"
        class="col-sm-2"
      >
        <div class="source-card" @click="openSource(source.code)">
          <div class="icon">
            <i class="fa fa-book"></i>
          </div>
          <div class="title">{{ source.title }}</div>
          <span
            v-if="source.source?.status"
            :class="['status', getStatusClass(source.source.status)]"
          >
            {{ sourcesStore.getStatusLabel(source.source.status) }}
            <span v-if="source.source.status === 'indexed' && source.source.indexCount">
              ({{ source.source.indexCount }})
            </span>
          </span>
          <span v-else class="status not-indexed">
            {{ sourcesStore.getStatusLabel('not_indexed') }}
          </span>
        </div>
      </div>
    </div>
  </div>
</template>
