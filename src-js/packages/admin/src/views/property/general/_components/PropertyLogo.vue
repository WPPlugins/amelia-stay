<template>
  <!-- Logo -->
  <div class="am-flex am-align-items-center am-gap-16">
    <div class="amst-property-logo">
      <img v-if="preview" :src="preview" :alt="t('property.general.logo')" />
      <span v-else class="medium-16">{{ initials }}</span>
    </div>
    <div class="am-flex am-flex-direction-column am-gap-8 am-min-width-0">
      <div class="am-flex am-flex-wrap-wrap am-gap-8">
        <AmButtonAction priority="secondary" type="border" icon-start="upload" @click="upload">
          {{ t('property.general.uploadLogo') }}
        </AmButtonAction>
        <AmButtonAction
          v-if="modelValue"
          priority="secondary"
          type="ghost"
          @click="emit('update:modelValue', null)"
        >
          {{ t('property.general.removeLogo') }}
        </AmButtonAction>
      </div>
      <span class="regular-12 amst-property-general__muted">{{
        t('property.general.logoFormat')
      }}</span>
      <span v-if="error" class="regular-12">{{ error }}</span>
    </div>
  </div>
  <!-- /Logo -->
</template>
<script setup lang="ts">
const props = defineProps<{ modelValue: number | null; name: string; error?: string }>()
const emit = defineEmits<{ 'update:modelValue': [number | null] }>()
const { t } = useI18n()
const preview = ref('')
const initials = computed(() =>
  props.name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((word) => [...word][0] ?? '')
    .join('')
    .toUpperCase(),
)
const { openMediaModal } = utilMedia()
watch(
  () => props.modelValue,
  () => {
    void loadPreview()
  },
)
onMounted(() => {
  void loadPreview()
})
onBeforeUnmount(() => {
  generation++
})
let generation = 0
let selected: WpMediaAttachment | undefined
const loadPreview = async () => {
  const request = ++generation
  const id = props.modelValue
  preview.value = selected?.id === id ? selected.url : ''
  if (!id || preview.value) return
  const attachment = window.wp?.media?.attachment?.(id)
  if (!attachment) return
  try {
    await attachment.fetch()
    if (request === generation) preview.value = attachment.toJSON().url
  } catch {
    /* An unavailable preview must not prevent replacement. */
  }
}
const upload = () =>
  openMediaModal((attachments) => {
    const attachment = attachments[0]
    if (!attachment) return
    selected = attachment
    preview.value = attachment.url
    emit('update:modelValue', attachment.id)
  }, 'logo')
</script>
<style scoped lang="scss">
.amst-property-logo {
  width: 64px;
  height: 64px;
  flex: 0 0 64px;
  background: var(--theme-main-danube-o5);
  border-radius: 8px;
  display: grid;
  place-items: center;
  overflow: hidden;
  // Preview
  img {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }
}
</style>
