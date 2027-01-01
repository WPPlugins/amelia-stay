<template>
  <!-- Rate plan sections -->
  <AmMenu :default-active="section" :mode="isMobile ? 'horizontal' : 'vertical'" :ellipsis="false">
    <AmMenuItem
      v-for="item in sections"
      :key="item.value"
      :index="item.value"
      :icon-name="item.icon"
      :is-active="section === item.value"
      :is-invalid="invalid.includes(item.value)"
      :class="{ 'is-active': section === item.value }"
      :disabled="disabled"
      @click="section = item.value"
    >
      <span>{{ t(`ratePlans.${item.label}`) }}</span>
    </AmMenuItem>
  </AmMenu>
  <!-- /Rate plan sections -->
</template>

<script setup lang="ts">
withDefaults(defineProps<{ disabled: boolean; invalid?: readonly string[] }>(), {
  invalid: () => [],
})
const section = defineModel<string>({ required: true })
const { isMobile } = utilResponsive()
const { t } = useI18n()
const sections = [
  { value: 'general', label: 'general', icon: 'details' },
  { value: 'prices', label: 'pricing', icon: 'tag' },
  { value: 'booking', label: 'booking', icon: 'settings' },
]
</script>
