/**
 * Global shared types for the Agentfy admin module
 */

// Language configuration from OpenCart
export interface ILanguage {
  language_id: number
  code: string
  name: string
}

// Source indexing status
export enum SourceStatusTypes {
  NotIndexed = 'not_indexed',
  Queued = 'queued',
  Pending = 'pending',
  Indexing = 'indexing',
  Summarizing = 'summarizing',
  Indexed = 'indexed',
  Failed = 'failed',
  NotFound = 'not_found',
  IndexStopped = 'index_stopped'
}

// API response wrapper
export interface IApiResponse<T = unknown> {
  success?: boolean
  error?: string | string[]
  data?: T
}

// Global config passed from PHP
export interface IAppConfig {
  // URLs and tokens
  baseUrl: string
  siteUrl?: string
  userToken: string
  cancelUrl: string
  docsUrl?: string

  // Page header
  headingTitle: string
  version: string
  breadcrumbs: IBreadcrumb[]

  // Store
  storeId: number
  storeName: string

  // Settings
  settings: IModuleSettings
  display: IDisplaySettings

  // Status and keys
  status: number
  apiKeyIsSet: boolean
  apiKeyMasked: string
  mcpApiKeyIsSet: boolean
  mcpApiKeyMasked: string
  mcpAdminUrl: string
  mcpCustomerUrl: string

  // Agents
  agent?: IAgentData
  adminAgent?: IAgentData
  team?: string

  // Sources
  sources: ISourceConfig[]

  // Languages and texts
  languages: ILanguage[]
  texts: Record<string, string>

  // API URLs
  urls?: {
    save: string
    createAgent: string
    createTeam: string
    launch: string
    sourceAction: string
  }
}

// Breadcrumb item
export interface IBreadcrumb {
  text: string
  href: string
}

// Module settings from database
export interface IModuleSettings {
  api_key: string
  api_url: string
  mcp_api_key: string
  team_id: string
  agent_id: string
  admin_agent_id: string
  topseller_count: number
  bestseller_count: number
  index_out_of_stock: number
  index_disabled_products: number
  admin_only_access: number
  product_template: string
  category_template: string
  manufacturer_template: string
}

// Display/button settings
export interface IButtonPosition {
  left: string
  top: string
  right: string
  bottom: string
}

export interface IButtonSettings {
  title: string
  icon: string
  color: string
  size: 'xs' | 'sm' | 'md' | 'lg' | 'xl'
  type: 'rounded' | 'square' | 'circle'
  shadow: 'none' | 'sm' | 'md' | 'lg'
  animation: 'none' | 'pulse' | 'bounce'
  position: IButtonPosition
}

export interface IDisplaySettings {
  welcomeMessage: Record<number, string>
  button: IButtonSettings
}

// Source configuration
export interface ISourceData {
  id: string
  status: SourceStatusTypes
  indexCount?: number
}

export interface ISourceConfig {
  code: string
  title: string
  source?: ISourceData
}

// Agent data
export interface IAgentData {
  id: string
  name: string
  prompt: string
}

// Team data
export interface ITeamData {
  id: string
  name: string
  codename: string
}

// Chat message
export interface IChatMessage {
  id: string
  role: 'user' | 'assistant' | 'error'
  content: string
  timestamp: number
}
