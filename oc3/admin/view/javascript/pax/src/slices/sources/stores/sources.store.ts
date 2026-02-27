import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { ISourceConfig, SourceStatusTypes } from '@/types'

const STATUS_LABELS: Record<string, string> = {
  not_indexed: 'Not Indexed',
  queued: 'Queued',
  pending: 'Pending',
  indexing: 'Indexing',
  summarizing: 'Summarizing',
  indexed: 'Indexed',
  failed: 'Failed',
  not_found: 'Not Found',
  index_stopped: 'Stopped'
}

export const useSourcesStore = defineStore('sources', () => {
  // State
  const sources = ref<ISourceConfig[]>([])
  const loading = ref<boolean>(false)
  const error = ref<string | null>(null)

  // Actions
  function init(sourcesData: ISourceConfig[] | undefined): void {
    if (sourcesData) {
      sources.value = sourcesData
    }
  }

  function getStatusLabel(status: SourceStatusTypes | string): string {
    return STATUS_LABELS[status] || status
  }

  function updateSourceStatus(code: string, status: SourceStatusTypes, indexCount?: number): void {
    const source = sources.value.find(s => s.code === code)
    if (source) {
      if (!source.source) {
        source.source = { id: '', status, indexCount }
      } else {
        source.source.status = status
        if (indexCount !== undefined) {
          source.source.indexCount = indexCount
        }
      }
    }
  }

  function setLoading(val: boolean): void {
    loading.value = val
  }

  function setError(msg: string | null): void {
    error.value = msg
  }

  return {
    // State
    sources,
    loading,
    error,
    // Actions
    init,
    getStatusLabel,
    updateSourceStatus,
    setLoading,
    setError
  }
})
