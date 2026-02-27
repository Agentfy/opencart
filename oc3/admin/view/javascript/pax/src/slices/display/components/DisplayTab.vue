<script setup lang="ts">
import { inject, computed, type CSSProperties } from 'vue'
import { useSettingsStore } from '#settings/stores/settings.store'
import type { IAppConfig } from '@/types'

const config = inject<IAppConfig>('config')!
const settingsStore = useSettingsStore()

const buttonStyle = computed<CSSProperties>(() => {
  const btn = settingsStore.displaySettings.button
  const styles: CSSProperties = {
    backgroundColor: btn.color,
    color: 'white',
    display: 'inline-flex',
    alignItems: 'center',
    gap: '8px',
    padding: '12px 20px',
    cursor: 'pointer',
    border: 'none'
  }

  if (btn.type === 'rounded') styles.borderRadius = '9999px'
  else if (btn.type === 'square') styles.borderRadius = '0'
  else if (btn.type === 'circle') {
    styles.borderRadius = '9999px'
    styles.width = '50px'
    styles.height = '50px'
    styles.padding = '0'
    styles.justifyContent = 'center'
  }

  if (btn.shadow === 'sm') styles.boxShadow = '0 1px 2px 0 rgb(0 0 0 / 0.05)'
  else if (btn.shadow === 'md') styles.boxShadow = '0 4px 6px -1px rgb(0 0 0 / 0.1)'
  else if (btn.shadow === 'lg') styles.boxShadow = '0 10px 15px -3px rgb(0 0 0 / 0.1)'

  const sizes: Record<string, string> = { xs: '12px', sm: '14px', md: '16px', lg: '18px', xl: '20px' }
  styles.fontSize = sizes[btn.size] || '16px'

  return styles
})

const animationClass = computed<string>(() => {
  const anim = settingsStore.displaySettings.button.animation
  if (anim === 'pulse') return 'animation-pulse'
  if (anim === 'bounce') return 'animation-bounce'
  return ''
})
</script>

<template>
  <div class="display-tab">
    <legend>{{ config.texts?.tab_display || 'Display Settings' }}</legend>
    <p class="help-block" style="margin-bottom: 20px;">{{ config.texts?.text_subtitle_display || 'Configure the chat button appearance' }}</p>

    <div class="row">
      <!-- Preview -->
      <div class="col-sm-4">
        <div class="panel panel-default">
          <div class="panel-heading">
            <h3 class="panel-title">Preview</h3>
          </div>
          <div class="panel-body text-center" style="min-height: 200px; background: #f5f5f5; display: flex; align-items: center; justify-content: center;">
            <div :style="buttonStyle" :class="animationClass">
              <i class="fa fa-comments"></i>
              <span v-if="settingsStore.displaySettings.button.type !== 'circle'">
                {{ settingsStore.displaySettings.button.title }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Settings -->
      <div class="col-sm-8">
        <!-- Welcome Message -->
        <fieldset>
          <legend>{{ config.texts?.entry_welcome_message || 'Welcome Message' }}</legend>
          <div v-for="lang in settingsStore.languages" :key="lang.language_id" class="form-group">
            <label class="col-sm-2 control-label">{{ lang.code.toUpperCase() }}</label>
            <div class="col-sm-10">
              <input
                type="text"
                class="form-control"
                v-model="settingsStore.displaySettings.welcomeMessage[lang.language_id]"
              />
            </div>
          </div>
        </fieldset>

        <!-- Button Settings -->
        <fieldset>
          <legend>Button Settings</legend>
          <div class="form-group">
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_name || 'Button Title' }}</label>
            <div class="col-sm-4">
              <input type="text" class="form-control" v-model="settingsStore.displaySettings.button.title" />
            </div>
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_icon || 'Icon' }}</label>
            <div class="col-sm-4">
              <input type="text" class="form-control" v-model="settingsStore.displaySettings.button.icon" />
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_color || 'Color' }}</label>
            <div class="col-sm-4">
              <div class="input-group">
                <input type="text" class="form-control" v-model="settingsStore.displaySettings.button.color" />
                <span class="input-group-addon" style="padding: 0; border: none;">
                  <input
                    type="color"
                    v-model="settingsStore.displaySettings.button.color"
                    style="width: 34px; height: 34px; border: none; cursor: pointer;"
                  />
                </span>
              </div>
            </div>
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_size || 'Size' }}</label>
            <div class="col-sm-4">
              <select class="form-control" v-model="settingsStore.displaySettings.button.size">
                <option value="xs">XS</option>
                <option value="sm">SM</option>
                <option value="md">MD</option>
                <option value="lg">LG</option>
                <option value="xl">XL</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_type || 'Type' }}</label>
            <div class="col-sm-4">
              <select class="form-control" v-model="settingsStore.displaySettings.button.type">
                <option value="rounded">Rounded</option>
                <option value="square">Square</option>
                <option value="circle">Circle</option>
              </select>
            </div>
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_shadow || 'Shadow' }}</label>
            <div class="col-sm-4">
              <select class="form-control" v-model="settingsStore.displaySettings.button.shadow">
                <option value="none">None</option>
                <option value="sm">Small</option>
                <option value="md">Medium</option>
                <option value="lg">Large</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_animation || 'Animation' }}</label>
            <div class="col-sm-10">
              <select class="form-control" v-model="settingsStore.displaySettings.button.animation">
                <option value="none">None</option>
                <option value="pulse">Pulse</option>
                <option value="bounce">Bounce</option>
              </select>
            </div>
          </div>
        </fieldset>

        <!-- Position -->
        <fieldset>
          <legend>Position</legend>
          <div class="form-group">
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_position_left || 'Left' }}</label>
            <div class="col-sm-4">
              <input type="text" class="form-control" v-model="settingsStore.displaySettings.button.position.left" placeholder="e.g., 20px" />
            </div>
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_position_top || 'Top' }}</label>
            <div class="col-sm-4">
              <input type="text" class="form-control" v-model="settingsStore.displaySettings.button.position.top" placeholder="e.g., 20px" />
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_position_right || 'Right' }}</label>
            <div class="col-sm-4">
              <input type="text" class="form-control" v-model="settingsStore.displaySettings.button.position.right" placeholder="e.g., 20px" />
            </div>
            <label class="col-sm-2 control-label">{{ config.texts?.entry_button_position_bottom || 'Bottom' }}</label>
            <div class="col-sm-4">
              <input type="text" class="form-control" v-model="settingsStore.displaySettings.button.position.bottom" placeholder="e.g., 20px" />
            </div>
          </div>
        </fieldset>
      </div>
    </div>
  </div>
</template>

<style lang="scss"  >
.display-tab {
.animation-pulse {
  animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.animation-bounce {
  animation: bounce 1s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

@keyframes bounce {
  0%, 100% { transform: translateY(-25%); animation-timing-function: cubic-bezier(0.8, 0, 1, 1); }
  50% { transform: translateY(0); animation-timing-function: cubic-bezier(0, 0, 0.2, 1); }
}
}
</style>
