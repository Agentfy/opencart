import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { IChatMessage } from '@/types'

export const useChatStore = defineStore('chat', () => {
  // State
  const messages = ref<IChatMessage[]>([])
  const isProcessing = ref<boolean>(false)
  const chatId = ref<string | null>(null)
  const error = ref<string | null>(null)

  // Actions
  function addMessage(role: IChatMessage['role'], content: string): IChatMessage {
    const message: IChatMessage = {
      id: `msg_${Date.now()}_${Math.random().toString(36).substring(2, 11)}`,
      role,
      content,
      timestamp: Date.now()
    }
    messages.value.push(message)
    return message
  }

  function updateLastMessage(content: string): void {
    if (messages.value.length > 0) {
      const lastMessage = messages.value[messages.value.length - 1]
      lastMessage.content = content
    }
  }

  function appendToLastMessage(content: string): void {
    if (messages.value.length > 0) {
      const lastMessage = messages.value[messages.value.length - 1]
      lastMessage.content += content
    }
  }

  async function sendMessage(content: string): Promise<void> {
    if (isProcessing.value) return

    // Add user message
    addMessage('user', content)

    // Add placeholder for assistant
    addMessage('assistant', '')

    isProcessing.value = true
    error.value = null

    try {
      // TODO: Implement actual chat API call with streaming
      // For now, simulate a response
      await new Promise(resolve => setTimeout(resolve, 1000))
      updateLastMessage('This is a placeholder response. Chat API integration pending.')
    } catch (e) {
      error.value = (e as Error).message
      addMessage('error', error.value)
    } finally {
      isProcessing.value = false
    }
  }

  function clearMessages(): void {
    messages.value = []
    chatId.value = null
  }

  function setProcessing(val: boolean): void {
    isProcessing.value = val
  }

  return {
    // State
    messages,
    isProcessing,
    chatId,
    error,
    // Actions
    addMessage,
    updateLastMessage,
    appendToLastMessage,
    sendMessage,
    clearMessages,
    setProcessing
  }
})
