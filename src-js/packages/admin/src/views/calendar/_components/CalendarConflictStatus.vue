<template>
  <!-- Conflict Status -->
  <div
    v-if="props.loading || props.error"
    class="am-flex am-align-items-center am-justify-content-between am-gap-8 text-secondary"
    role="status"
  >
    <span>{{ props.loading ? t('calendar.messages.conflictsLoading') : props.error }}</span>
    <AmButtonAction
      v-if="!props.loading && props.error"
      priority="secondary"
      type="ghost"
      @click="emit('retry')"
    >
      {{ t('calendar.actions.retry') }}
    </AmButtonAction>
  </div>
  <!-- /Conflict Status -->
</template>

<script setup lang="ts">
const { t } = useI18n()
const props = defineProps<{
  loading: boolean
  error: string | null
}>()
const emit = defineEmits<{ retry: [] }>()
</script>
