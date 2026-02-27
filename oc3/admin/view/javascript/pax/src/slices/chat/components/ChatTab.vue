<script setup lang="ts">
import { ref, inject, computed, nextTick } from 'vue'
import { useChatStore } from '../stores/chat.store'
import { useSettingsStore } from '#settings/stores/settings.store'
import type { IAppConfig } from '@/types'

const config = inject<IAppConfig>('config')!
const chatStore = useChatStore()
const settingsStore = useSettingsStore()

const messageInput = ref<string>('')
const messagesContainer = ref<HTMLElement | null>(null)

const hasAgent = computed<boolean>(() => !!settingsStore.moduleSettings.admin_agent_id)

const examplePrompts = computed<string[]>(() => [
  config.texts?.text_chat_example_1 || 'Show me the top selling products',
  config.texts?.text_chat_example_2 || 'What orders were placed today?',
  config.texts?.text_chat_example_3 || 'List low stock products',
  config.texts?.text_chat_example_4 || 'Show customer statistics'
])

const sendMessage = async (): Promise<void> => {
  const message = messageInput.value.trim()
  if (!message || chatStore.isProcessing) return

  messageInput.value = ''
  await chatStore.sendMessage(message)

  nextTick(() => {
    if (messagesContainer.value) {
      messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
    }
  })
}

const useExample = (prompt: string): void => {
  messageInput.value = prompt
  sendMessage()
}

const formatMessage = (text: string): string => {
  if (!text) return ''
  let result = text
  result = result.replace(/```(\w+)?\n?([\s\S]*?)\n?```/g, '<pre><code>$2</code></pre>')
  result = result.replace(/`([^`]+)`/g, '<code>$1</code>')
  result = result.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
  result = result.replace(/\n/g, '<br>')
  return result
}
</script>

<template>
  <div class="chat-tab">
    <legend>{{ config.texts?.text_chat_title || 'AI Assistant' }}</legend>
    <p class="help-block" style="margin-bottom: 20px;">{{ config.texts?.text_chat_subtitle || 'Chat with your AI assistant' }}</p>

    <div v-if="!hasAgent" class="alert alert-warning">
      {{ config.texts?.text_chat_no_agent || 'Please configure an Admin Agent in the Catalog tab to use the chat feature.' }}
    </div>

    <div v-else class="panel panel-default">
      <div class="panel-body" style="padding: 0;">
        <!-- Messages -->
        <div ref="messagesContainer" class="chat-messages" style="height: 400px; overflow-y: auto; padding: 15px; background: #f5f5f5;">
          <!-- Welcome / Examples -->
          <div v-if="chatStore.messages.length === 0" class="text-center" style="padding: 50px 0;">
            <p><strong>{{ config.texts?.text_chat_examples || 'Try these examples:' }}</strong></p>
            <div class="row" style="max-width: 600px; margin: 20px auto;">
              <div v-for="prompt in examplePrompts" :key="prompt" class="col-sm-6" style="margin-bottom: 10px;">
                <button
                  type="button"
                  class="btn btn-default btn-block text-left"
                  style="white-space: normal; height: auto; padding: 10px;"
                  @click="useExample(prompt)"
                >
                  {{ prompt }}
                </button>
              </div>
            </div>
          </div>

          <!-- Messages -->
          <div
            v-for="message in chatStore.messages"
            :key="message.id"
            :class="['chat-message', message.role === 'user' ? 'user' : 'assistant', message.role === 'error' ? 'error' : '']"
          >
            <div v-if="message.role === 'assistant'" v-html="formatMessage(message.content)" />
            <div v-else>{{ message.content }}</div>
          </div>

          <!-- Typing indicator -->
          <div v-if="chatStore.isProcessing" class="chat-message assistant">
            <span class="typing-indicator">
              <span></span><span></span><span></span>
            </span>
          </div>
        </div>

        <!-- Input -->
        <div class="panel-footer" style="padding: 15px; background: #fff; border-top: 1px solid #ddd;">
          <div class="input-group">
            <textarea
              v-model="messageInput"
              class="form-control"
              :placeholder="config.texts?.text_chat_placeholder || 'Type your message...'"
              rows="2"
              style="resize: none;"
              @keydown.enter.exact.prevent="sendMessage"
            ></textarea>
            <span class="input-group-btn" style="vertical-align: bottom;">
              <button
                type="button"
                class="btn btn-primary"
                style="height: 58px;"
                :disabled="chatStore.isProcessing || !messageInput.trim()"
                @click="sendMessage"
              >
                <i class="fa fa-send"></i>
              </button>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style lang="scss">
.chat-tab {

.chat-message {
max-width: 80%;
padding: 10px 15px;
border-radius: 4px;
margin-bottom: 10px;
}

.chat-message.user {
margin-left: auto;
background: #337ab7;
color: #fff;
}

.chat-message.assistant {
background: #fff;
border: 1px solid #ddd;
}

.chat-message.error {
background: #f2dede;
color: #a94442;
border-color: #ebccd1;
}

.chat-message :deep(pre) {
background: #f5f5f5;
padding: 10px;
border-radius: 4px;
overflow-x: auto;
margin: 10px 0;
}

.chat-message :deep(code) {
background: #eee;
padding: 2px 4px;
border-radius: 2px;
font-size: 12px;
}

.chat-message :deep(pre code) {
background: none;
padding: 0;
}

.typing-indicator {
display: flex;
gap: 4px;
padding: 5px 0;
}

.typing-indicator span {
width: 8px;
height: 8px;
background: #999;
border-radius: 50%;
animation: bounce 1.4s infinite ease-in-out both;
}

.typing-indicator span:nth-child(1) { animation-delay: 0s; }
.typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
.typing-indicator span:nth-child(3) { animation-delay: 0.4s; }

@keyframes bounce {
0%, 80%, 100% { transform: scale(0); }
40% { transform: scale(1); }
}
}
</style>
