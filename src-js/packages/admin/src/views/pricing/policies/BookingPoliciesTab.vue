<template>
  <!-- Booking Policies -->
  <div ref="root" class="amst-booking-policies am-flex am-flex-direction-column am-gap-24">
    <PageEmptyState v-if="!canRead" :title="t('bookingPolicies.forbidden')" />
    <PageEmptyState v-else-if="!property" :title="t('bookingPolicies.noProperty')" />
    <template v-else>
      <!-- Toolbar -->
      <PageToolbar
        v-if="!mobile"
        v-model:search="query"
        :search-label="t('bookingPolicies.search')"
        :show-sort="false"
        :show-add-new="false"
        :search-width="240"
        :actions="toolbarActions"
        edit-table-page="bookingPoliciesPage"
        :fixed-columns="['name']"
      >
        <template v-if="canManage" #custom-button
          ><AmButtonAction
            data-policy-create
            icon-start="plus"
            :icon-only="!wide"
            :aria-label="t('bookingPolicies.new')"
            @click="router.push('/policies/new')"
            ><template v-if="wide">{{ t('bookingPolicies.create') }}</template></AmButtonAction
          ></template
        >
      </PageToolbar>
      <div v-else class="am-flex am-align-items-center am-justify-content-between am-gap-16">
        <AmInput
          v-model="query"
          class="amst-booking-policies__search"
          icon-start="search"
          :placeholder="t('bookingPolicies.search')"
          :aria-label="t('bookingPolicies.search')"
          clearable
        />
        <AmButtonAction
          v-if="canManage"
          data-policy-create
          icon-start="plus"
          :aria-label="t('bookingPolicies.new')"
          @click="router.push('/policies/new')"
        />
      </div>
      <!-- /Toolbar -->
      <div v-if="error" role="alert">
        <AmAlert type="error" :title="error" full-width /><AmButtonAction
          priority="secondary"
          @click="load"
          >{{ t('bookingPolicies.retry') }}</AmButtonAction
        >
      </div>
      <PageEmptyState
        v-else-if="!loading && !rows.length"
        :title="t(`bookingPolicies.${policies.length ? 'noResults' : 'empty'}`)"
        :subtitle="t(`bookingPolicies.${policies.length ? 'noResultsHint' : 'emptyHint'}`)"
        ><template #actionButton
          ><AmButtonAction
            v-if="canManage && !policies.length"
            @click="router.push('/policies/new')"
            >{{ t('bookingPolicies.new') }}</AmButtonAction
          ></template
        ></PageEmptyState
      >
      <BookingPoliciesList
        v-else
        :policies="rows"
        :loading="loading"
        :can-manage="canManage"
        @view="selected = $event"
        @edit="edit"
        @delete="open($event, 'delete')"
        @default="open($event, 'default')"
        @sort="descending = !descending"
      />
    </template>
    <!-- Policy Details -->
    <BookingPolicyDrawer
      v-if="selected && property && canRead"
      :key="`${property.id}-${selected.id}`"
      :policy="selected"
      :property="property"
      :policies="policies"
      :can-manage="canManage"
      @close="closeDrawer"
      @edit="edit(selected)"
      @delete="open(selected, 'delete')"
      @default="open(selected, 'default')"
    />
    <!-- /Policy Details -->
  </div>
  <!-- /Booking Policies -->

  <!-- Policy Dialog -->
  <Teleport to="body">
    <BookingPolicyActionDialog
      v-if="action && property && canManage"
      :policy="action.policy"
      :kind="action.kind"
      :property-id="property.id"
      :current-default-name="currentDefaultName"
      @close="close"
      @saved="saved"
      @refresh="refreshAction"
    />
  </Teleport>
  <!-- /Policy Dialog -->
</template>
<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core'
import type { BookingPolicy } from '@ameliastay/shared'
import type { ContextMenuAction } from '@admin/types'
import { useBookingPolicies } from './useBookingPolicies'
import { filterPolicies } from './bookingPolicies'
import BookingPoliciesList from './BookingPoliciesList.vue'
import BookingPolicyActionDialog from './BookingPolicyActionDialog.vue'
import BookingPolicyDrawer from './BookingPolicyDrawer.vue'
const { t, locale } = useI18n()
const mobile = useMediaQuery('(max-width: 767px)')
const wide = useMediaQuery('(min-width: 1040px)')
const router = useRouter()
const { showEditTableDialog } = useToolbarStore()
const { property, policies, loading, error, load, canRead, canManage } = useBookingPolicies()
const root = useTemplateRef('root')
const query = ref('')
const descending = ref(false)
const action = ref<{ policy: BookingPolicy; kind: 'delete' | 'default' } | null>(null)
const selected = ref<BookingPolicy | null>(null)
const currentDefaultName = computed(() => policies.value.find((policy) => policy.is_default)?.name)
const toolbarActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('bookingPolicies.columns'),
    icon: 'table',
    iconType: 'line',
    iconOnly: true,
    value: 'edit-table',
    handler: showEditTableDialog,
  },
])
const rows = computed(() =>
  filterPolicies(policies.value, query.value, locale.value, descending.value),
)
watch(
  () => property.value?.id,
  () => {
    action.value = null
    selected.value = null
    query.value = ''
  },
  { flush: 'sync' },
)
const edit = (policy: BookingPolicy) => {
  if (canManage) {
    selected.value = null
    void router.push(`/policies/${policy.id}/edit`)
  }
}
const closeDrawer = async () => {
  const id = selected.value?.id
  selected.value = null
  await nextTick()
  root.value?.querySelector<HTMLElement>(`[data-policy-view="${id}"]`)?.focus()
}
const open = (policy: BookingPolicy, kind: 'delete' | 'default') => {
  if (canManage) action.value = { policy, kind }
}
const close = async () => {
  const id = action.value?.policy.id
  action.value = null
  await nextTick()
  requestAnimationFrame(() => {
    void focusAction(id)
  })
}
const refreshAction = async () => {
  const current = action.value
  const id = property.value?.id
  await load()
  if (action.value !== current || property.value?.id !== id || !current) return
  const policy = policies.value.find((row) => row.id === current.policy.id)
  if (policy) {
    action.value = { ...current, policy }
    if (selected.value?.id === policy.id) selected.value = policy
  }
}
const focusAction = async (id?: number) => {
  await nextTick()
  const drawerTrigger = document.querySelector<HTMLElement>(
    `.amst-policy-drawer [data-policy-actions="${id}"]`,
  )
  const trigger = root.value?.querySelector<HTMLElement>(`[data-policy-actions="${id}"]`)
  const fallback = Array.from(
    root.value?.querySelectorAll<HTMLElement>('[data-policy-create]') ?? [],
  ).find((element) => element.offsetWidth > 0)
  ;(drawerTrigger ?? trigger ?? fallback)?.focus()
}
const saved = async () => {
  const id = action.value?.policy.id
  const propertyId = property.value?.id
  close()
  await load()
  if (property.value?.id === propertyId) {
    if (selected.value)
      selected.value = policies.value.find((row) => row.id === selected.value?.id) ?? null
    await focusAction(id)
  }
}
</script>
<style scoped lang="scss">
.amst-booking-policies {
  min-width: 0;
  width: 100%;
  // Toolbar
  &__search {
    max-width: 320px;
    min-width: 0;
  }
}
</style>
