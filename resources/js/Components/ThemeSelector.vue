<script setup>
import { ref, onMounted, onUnmounted, computed, useId } from 'vue';
import themeManager from '@/themeManager.js';
import { changeAccountTheme } from '@/utils/accountTheme';

const uid = useId();
const currentTheme = ref('light');
const currentColorScheme = ref('marca');

const colorSchemes = [
  { value: 'marca', label: 'Ameixa', icon: 'contrast' },
  { value: 'rosa', label: 'Rosa', icon: 'flower' },
  { value: 'azul', label: 'Azul', icon: 'water' },
];

const schemeIndex = computed(() => Math.max(0, colorSchemes.findIndex((s) => s.value === currentColorScheme.value)));

// O evento themeChanged atualiza os botões, inclusive se a gravação falhar
const changeColorScheme = (colorScheme) => changeAccountTheme({ colorScheme });

const changeTheme = (theme) => changeAccountTheme({ theme });

// Escutar mudanças do themeManager
const syncTheme = (e) => {
  currentTheme.value = e.detail.theme;
  currentColorScheme.value = e.detail.colorScheme;
};

onMounted(() => {
  // Sincronizar com o themeManager
  const themeState = themeManager.getCurrentTheme();
  currentTheme.value = themeState.theme;
  currentColorScheme.value = themeState.colorScheme;
  
  window.addEventListener('themeChanged', syncTheme);
});

onUnmounted(() => window.removeEventListener('themeChanged', syncTheme));
</script>

<template>
  <div class="theme-selector">
    <div class="space-y-4">
      <!-- Título -->
      <div class="text-center">
        <span class="text-sm font-medium text-surface">Personalização</span>
      </div>
      
      <!-- Slide Button Ameixa/Rosa/Azul -->
      <div class="space-y-2">
        <div :id="`${uid}-estilo`" class="text-xs font-semibold text-secondary">
          Estilo
        </div>
        <div class="slide-toggle-container">
          <div class="slide-toggle" role="group" :aria-labelledby="`${uid}-estilo`">
            <button
              v-for="scheme in colorSchemes"
              :key="scheme.value"
              type="button"
              :aria-pressed="currentColorScheme === scheme.value"
              @click="changeColorScheme(scheme.value)"
              :class="[
                'slide-option',
                currentColorScheme === scheme.value ? 'slide-active' : 'slide-inactive'
              ]"
            >
              <ion-icon :name="scheme.icon" class="w-5 h-5 slide-icon" aria-hidden="true"></ion-icon>
              <span class="slide-text">{{ scheme.label }}</span>
            </button>
            
            <!-- Indicador deslizante -->
            <div
              class="slide-indicator slide-indicator-left slide-indicator-third"
              :style="{ transform: `translateX(${schemeIndex * 100}%)` }"
            ></div>
          </div>
        </div>
      </div>
      
      <!-- Slide Button Claro/Escuro -->
      <div class="space-y-2">
        <div :id="`${uid}-modo`" class="text-xs font-semibold text-secondary">
          Modo
        </div>
        <div class="slide-toggle-container">
          <div class="slide-toggle" role="group" :aria-labelledby="`${uid}-modo`">
            <button
              type="button"
              :aria-pressed="currentTheme === 'light'"
              @click="changeTheme('light')"
              :class="[
                'slide-option',
                currentTheme === 'light' ? 'slide-active' : 'slide-inactive'
              ]"
            >
              <ion-icon name="sunny-outline" class="w-5 h-5 slide-icon" aria-hidden="true"></ion-icon>
              <span class="slide-text">Claro</span>
            </button>
            
            <button
              type="button"
              :aria-pressed="currentTheme === 'dark'"
              @click="changeTheme('dark')"
              :class="[
                'slide-option',
                currentTheme === 'dark' ? 'slide-active' : 'slide-inactive'
              ]"
            >
              <ion-icon name="moon-outline" class="w-5 h-5 slide-icon" aria-hidden="true"></ion-icon>
              <span class="slide-text">Escuro</span>
            </button>
            
            <!-- Indicador deslizante -->
            <div 
              class="slide-indicator"
              :class="currentTheme === 'dark' ? 'slide-indicator-right' : 'slide-indicator-left'"
            ></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.theme-selector {
  @apply w-full;
  display: block !important;
}

/* Container do slide toggle */
.slide-toggle-container {
  @apply relative;
}

.slide-toggle {
  /* Margem interna: o indicador a desconta para não passar da borda */
  --slide-pad: 4px;
  @apply relative flex rounded-lg;
  padding: var(--slide-pad);
  background: var(--surface);
  border: 1px solid var(--border);
}

/* Opções do slide */
.slide-option {
  @apply relative flex-1 flex flex-col items-center justify-center py-2 px-3 rounded-md transition-all duration-300 ease-in-out;
  min-height: 44px;
  z-index: 2;
  background: transparent;
  border: none;
  cursor: pointer;
}

.slide-active {
  color: var(--surface);
  font-weight: 600;
}

.slide-inactive {
  color: var(--text-secondary);
  font-weight: 500;
}

.slide-inactive:hover {
  color: var(--text);
}

.slide-option:focus-visible {
  outline: 2px solid var(--primary);
  outline-offset: 2px;
}

/* Ícones e texto */
.slide-icon {
  @apply text-sm mb-1;
}

.slide-text {
  @apply text-xs;
}

/* Indicador deslizante */
.slide-indicator {
  @apply absolute rounded-md transition-all duration-300 ease-in-out;
  top: var(--slide-pad);
  bottom: var(--slide-pad);
  width: calc(50% - var(--slide-pad));
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  box-shadow: 0 2px 4px color-mix(in srgb, var(--modal-backdrop) 13%, transparent);
  z-index: 1;
}

.slide-indicator-left {
  left: var(--slide-pad);
}

.slide-indicator-third {
  width: calc((100% - 2 * var(--slide-pad)) / 3);
}

.slide-indicator-right {
  left: 50%;
}

/* Efeitos de hover */
.slide-option:hover {
  transform: translateY(-1px);
}

.slide-option:active {
  transform: scale(0.98);
}

/* Responsividade */
@media (max-width: 640px) {
  .slide-toggle {
    --slide-pad: 2px;
  }
  
  .slide-option {
    @apply py-1.5 px-2;
  }
  
  .slide-icon {
    @apply text-xs mb-0.5;
  }
  
  .slide-text {
    @apply text-xs;
  }
}
</style>