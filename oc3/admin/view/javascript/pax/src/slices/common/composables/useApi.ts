import { inject } from 'vue'
import type { IAppConfig, IApiResponse, IAgentData, ITeamData } from '@/types'

interface IRequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE'
  params?: Record<string, string | number>
  body?: Record<string, unknown> | FormData | null
}

export function useApi() {
  const config = inject<IAppConfig>('config')

  const baseUrl = config?.baseUrl || ''
  const userToken = config?.userToken || ''
  const storeId = config?.storeId || 0

  const buildUrl = (route: string, params: Record<string, string | number> = {}): string => {
    const url = new URL(`${baseUrl}index.php`)
    url.searchParams.set('route', route)
    url.searchParams.set('user_token', userToken)
    url.searchParams.set('store_id', String(storeId))
    Object.entries(params).forEach(([key, value]) => {
      url.searchParams.set(key, String(value))
    })
    return url.toString()
  }

  const request = async <T = unknown>(
    route: string,
    options: IRequestOptions = {}
  ): Promise<IApiResponse<T>> => {
    const { method = 'GET', params = {}, body = null } = options
    const url = buildUrl(route, params)

    const fetchOptions: RequestInit = {
      method,
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      }
    }

    if (body && method !== 'GET') {
      if (body instanceof FormData) {
        delete (fetchOptions.headers as Record<string, string>)['Content-Type']
        fetchOptions.body = body
      } else if (typeof body === 'object') {
        fetchOptions.body = new URLSearchParams(
          body as Record<string, string>
        ).toString()
      }
    }

    const response = await fetch(url, fetchOptions)
    return response.json()
  }

  // Settings API
  const save = (formData: FormData): Promise<IApiResponse> => {
    return request('extension/module/agentfy/save', {
      method: 'POST',
      body: formData
    })
  }

  // Agent API
  const createAgent = (data: { name: string; prompt: string }): Promise<IApiResponse<{ agent: IAgentData }>> => {
    return request('extension/module/agentfy/createAgent', {
      method: 'POST',
      body: data as unknown as Record<string, unknown>
    })
  }

  const autocompleteAgents = (filterName: string): Promise<IApiResponse<IAgentData[]>> => {
    return request('extension/module/agentfy/autocompleteAgents', {
      params: { filter_name: filterName }
    })
  }

  // Team API
  const createTeam = (data: { name: string; codename: string }): Promise<IApiResponse<{ team: ITeamData }>> => {
    return request('extension/module/agentfy/createTeam', {
      method: 'POST',
      body: data as unknown as Record<string, unknown>
    })
  }

  const autocompleteTeams = (filterName: string): Promise<IApiResponse<ITeamData[]>> => {
    return request('extension/module/agentfy/autocompleteTeams', {
      params: { filter_name: filterName }
    })
  }

  // MCP API
  const getMcpApiKey = (): Promise<IApiResponse<{ mcp_api_key: string }>> => {
    return request('extension/module/agentfy/getMcpApiKey')
  }

  // Launch API
  const launch = (data: { email: string; password: string; prompt: string }): Promise<IApiResponse> => {
    return request('extension/module/agentfy/launch', {
      method: 'POST',
      body: data as unknown as Record<string, unknown>
    })
  }

  // Indexing API
  const indexing = (mode: string, type: string): Promise<IApiResponse> => {
    return request('extension/module/agentfy/indexing', {
      params: { mode, type }
    })
  }

  return {
    buildUrl,
    request,
    save,
    createAgent,
    autocompleteAgents,
    createTeam,
    autocompleteTeams,
    getMcpApiKey,
    launch,
    indexing
  }
}
