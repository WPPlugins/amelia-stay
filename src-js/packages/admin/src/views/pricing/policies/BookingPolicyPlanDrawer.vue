<template>
  <!-- Contextual Plan -->
  <RatePlanDrawer
    :plan="current"
    :plans="plans"
    :policies="policies"
    :property="property"
    :can-manage="canManage"
    :close-on-back="history.length === 0"
    can-go-back
    @back="back"
    @close="emit('close')"
    @view="history.push($event)"
    @edit="router.push(`/plans/${$event.id}/edit`)"
    @duplicate="router.push({ path: '/plans/new', query: { duplicate: $event.id } })"
    @create-derived="router.push({ path: '/plans/new', query: { parent: $event.id } })"
    @calendar="router.push({ path: '/', query: { plan: $event.id, property: property.id } })"
    @delete="deleteTarget = $event"
  />
  <!-- /Contextual Plan -->
  <!-- Delete Confirmation -->
  <Teleport to="body">
    <AmDialog
      v-if="deleteTarget"
      :model-value="true"
      :title="t('ratePlans.deleteTitle')"
      width="475"
      :close-on-click-modal="false"
      :close-on-press-escape="!deleting"
      @update:model-value="!deleting && (deleteTarget = null)"
    >
      <p class="am-m-0 medium-16">{{ deleteTarget.name }}</p>
      <p class="am-m-0 regular-14 am-mt-16">{{ t('ratePlans.deleteHint') }}</p>
      <p v-if="deleteError" role="alert">{{ deleteError }}</p>
      <template #footer>
        <AmButtonAction priority="secondary" :disabled="deleting" @click="deleteTarget = null">{{
          t('ratePlans.cancel')
        }}</AmButtonAction>
        <AmButtonAction priority="danger" :loading="deleting" @click="remove">{{
          t('ratePlans.delete')
        }}</AmButtonAction>
      </template>
    </AmDialog>
  </Teleport>
  <!-- /Delete Confirmation -->
</template>
<script setup lang="ts">
import { createApiClient, deleteRatePlan } from '@ameliastay/shared'
import type { RatePlan, BookingPolicy } from '@ameliastay/shared'
import type { CurrentPropertySettings } from '@admin/types/window-settings'
import RatePlanDrawer from '../plans/RatePlanDrawer.vue'
import { pricingError } from '../rateCalendar'
const { t } = useI18n()
const router = useRouter()
const props = defineProps<{
  plan: RatePlan
  plans: RatePlan[]
  policies: BookingPolicy[]
  property: CurrentPropertySettings
  canManage: boolean
}>()
const emit = defineEmits<{ close: []; deleted: [] }>()
const history = ref<RatePlan[]>([])
const deleteTarget = ref<RatePlan | null>(null)
const deleting = ref(false)
const deleteError = ref('')
const current = computed(() => history.value.at(-1) ?? props.plan)
const back = () => {
  if (history.value.length) history.value.pop()
  else emit('close')
}
const remove = async () => {
  if (!props.canManage || !deleteTarget.value || deleting.value) return
  deleting.value = true
  deleteError.value = ''
  try {
    await deleteRatePlan(createApiClient(), props.property.id, deleteTarget.value.id)
    emit('deleted')
    emit('close')
  } catch (caught) {
    deleteError.value = pricingError(caught).message || t('ratePlans.saveFailed')
  } finally {
    deleting.value = false
  }
}
</script>
