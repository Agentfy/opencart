import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { IAppConfig, IAgentData } from '@/types'

const defaultAgent: IAgentData = {
  id: '',
  name: '',
  prompt: ''
}

export const useAgentsStore = defineStore('agents', () => {
  // State
  const agent = ref<IAgentData>({ ...defaultAgent })
  const adminAgent = ref<IAgentData>({ ...defaultAgent })
  const team = ref<string>('')
  const loading = ref<boolean>(false)
  const error = ref<string | null>(null)

  // Actions
  function init(config: IAppConfig): void {
    if (config.agent) {
      agent.value = { ...defaultAgent, ...config.agent }
    }
    if (config.adminAgent) {
      adminAgent.value = { ...defaultAgent, ...config.adminAgent }
    }
    if (config.team) {
      team.value = config.team
    }
  }

  function setAgent(data: IAgentData): void {
    agent.value = { ...data }
  }

  function setAdminAgent(data: IAgentData): void {
    adminAgent.value = { ...data }
  }

  function setTeam(name: string): void {
    team.value = name
  }

  function updateAgentPrompt(prompt: string): void {
    agent.value.prompt = prompt
  }

  function updateAdminAgentPrompt(prompt: string): void {
    adminAgent.value.prompt = prompt
  }

  function setLoading(val: boolean): void {
    loading.value = val
  }

  function setError(msg: string | null): void {
    error.value = msg
  }

  return {
    // State
    agent,
    adminAgent,
    team,
    loading,
    error,
    // Actions
    init,
    setAgent,
    setAdminAgent,
    setTeam,
    updateAgentPrompt,
    updateAdminAgentPrompt,
    setLoading,
    setError
  }
})
