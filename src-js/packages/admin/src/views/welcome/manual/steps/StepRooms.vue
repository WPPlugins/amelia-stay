<template>
  <FormSection>
    <div
      ref="root"
      class="amst-welcome-rooms am-flex am-flex-direction-column am-gap-20"
      :class="{ 'amst-welcome-rooms--narrow': isNarrow, 'amst-welcome-rooms--compact': isCompact }"
    >
      <!-- Head: one label per column on a wide screen; the fields carry their own on a phone -->
      <div
        v-if="!isNarrow"
        class="amst-welcome-rooms__row amst-welcome-rooms__row--head"
        :class="{ 'amst-welcome-rooms__row--single': store.singleUnit }"
      >
        <span class="medium-12 text-secondary">{{ t('welcome.fields.roomTypeName') }}</span>
        <span class="medium-12 text-secondary">{{ t('welcome.fields.maxGuests') }}</span>
        <span class="am-flex am-align-items-center am-gap-4 medium-12 text-secondary">
          {{ t('welcome.manual.baseGuestsShort') }}
          <AmTooltip
            :content="t('welcome.manual.baseGuestsHint')"
            :trigger="['hover', 'focus']"
            placement="top"
          >
            <button
              type="button"
              class="amst-welcome-rooms__help am-flex am-cursor-pointer"
              :aria-label="t('welcome.manual.baseGuestsHint')"
            >
              <AmIcon
                name="question-circle"
                type="outline"
                size="xs"
                outer-size="16px"
                color="var(--map-base-danube-symbol-2)"
              />
            </button>
          </AmTooltip>
        </span>
        <span
          v-if="!store.singleUnit"
          class="am-flex am-align-items-center am-gap-4 medium-12 text-secondary"
        >
          {{ t('welcome.fields.units') }}
          <AmTooltip
            :content="t('welcome.manual.unitsHint')"
            :trigger="['hover', 'focus']"
            placement="top"
          >
            <button
              type="button"
              class="amst-welcome-rooms__help am-flex am-cursor-pointer"
              :aria-label="t('welcome.manual.unitsHint')"
            >
              <AmIcon
                name="question-circle"
                type="outline"
                size="xs"
                outer-size="16px"
                color="var(--map-base-danube-symbol-2)"
              />
            </button>
          </AmTooltip>
        </span>
        <span />
      </div>
      <!-- /Head -->

      <!-- Rows -->
      <div
        v-for="(room, index) in form.room_types"
        :key="index"
        class="amst-welcome-rooms__row"
        :class="{ 'amst-welcome-rooms__row--single': store.singleUnit }"
      >
        <AmFormItem
          :label="fieldLabel('welcome.fields.roomTypeName')"
          v-bind="store.infoFor(roomTypeField(index, 'name'))"
          class="amst-welcome-rooms__name"
        >
          <AmInput
            v-model="room.name"
            :aria-label="t('welcome.fields.roomTypeName')"
            :maxlength="MANUAL_LIMITS.roomTypeName"
          />
        </AmFormItem>
        <AmFormItem
          class="amst-welcome-rooms__number"
          :label="fieldLabel('welcome.fields.maxGuests')"
          v-bind="store.infoFor(roomTypeField(index, 'max_occupancy'))"
          force-has-value
        >
          <AmInputNumber
            :aria-label="t('welcome.fields.maxGuests')"
            :model-value="room.max_occupancy"
            :min="1"
            :max="MANUAL_LIMITS.guests"
            full-width
            @update:model-value="store.setMaxGuests(index, fromNumberField($event))"
          />
        </AmFormItem>
        <AmFormItem
          class="amst-welcome-rooms__number"
          :label="fieldLabel('welcome.manual.baseGuestsShort')"
          :tooltip="isNarrow ? t('welcome.manual.baseGuestsHint') : undefined"
          v-bind="store.infoFor(roomTypeField(index, 'base_occupancy'))"
          force-has-value
        >
          <AmInputNumber
            :aria-label="t('welcome.fields.baseGuests')"
            :model-value="room.base_occupancy"
            :min="1"
            :max="baseGuestsMax(room.max_occupancy)"
            full-width
            @update:model-value="room.base_occupancy = fromNumberField($event)"
          />
        </AmFormItem>
        <AmFormItem
          v-if="!store.singleUnit"
          class="amst-welcome-rooms__number"
          :label="fieldLabel('welcome.fields.units')"
          :tooltip="isNarrow ? t('welcome.manual.unitsHint') : undefined"
          v-bind="store.infoFor(roomTypeField(index, 'units'))"
          force-has-value
        >
          <AmInputNumber
            :aria-label="t('welcome.fields.units')"
            :model-value="room.units"
            :min="1"
            :max="MANUAL_LIMITS.units"
            full-width
            @update:model-value="room.units = fromNumberField($event)"
          />
        </AmFormItem>
        <div class="amst-welcome-rooms__remove">
          <AmButtonAction
            v-if="form.room_types.length > 1"
            icon-start="trash-bin"
            icon-only
            priority="secondary"
            type="ghost"
            size="xs"
            :aria-label="t('welcome.manual.removeRoomType', { number: index + 1 })"
            :disabled="store.isSaving"
            @click="removeRoomType(index)"
          />
        </div>
      </div>
      <!-- /Rows -->

      <!-- Add Room Type -->
      <div class="am-flex am-flex-direction-column am-gap-8 am-align-items-start">
        <AmButtonAction
          icon-start="plus"
          priority="secondary"
          type="ghost"
          :disabled="!store.canAddRoomType || store.isSaving"
          @click="addRoomType"
        >
          {{ t('welcome.manual.addRoomType') }}
        </AmButtonAction>
        <span v-if="!store.canAddRoomType" class="regular-12 text-secondary">
          {{ t('welcome.manual.maxRoomTypes', { max: MANUAL_LIMITS.roomTypes }) }}
        </span>
      </div>
      <!-- /Add Room Type -->
    </div>
  </FormSection>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core'
import { fromNumberField } from '@admin/utils/pages/welcome/utilWelcomeForm'
import FormSection from '@admin/components/form/FormSection.vue'
import { useWelcomeManualStore } from '@admin/stores/pages/welcome/welcomeManualStore'
import { MANUAL_LIMITS, roomTypeField } from '../welcomeManualForm'

/** Below this width a row takes two lines, each field with its own label. */
const NARROW_WIDTH = 640
/** Below this width (a phone) each number gets a line of its own. */
const COMPACT_WIDTH = 440

const { t } = useI18n()
const store = useWelcomeManualStore()
const { form } = storeToRefs(store)

const root = useTemplateRef<HTMLElement>('root')
const { width } = useElementSize(root)

const isNarrow = computed(() => width.value > 0 && width.value < NARROW_WIDTH)
const isCompact = computed(() => width.value > 0 && width.value < COMPACT_WIDTH)

/** The guests in the price go up to what the room holds (the limit while that is not a number). */
const baseGuestsMax = (maxGuests: number) =>
  Number.isInteger(maxGuests) && maxGuests >= 1 ? maxGuests : MANUAL_LIMITS.guests

/** A field's own label only when the column head is not shown. */
const fieldLabel = (key: string) => (isNarrow.value ? t(key) : undefined)

/** The name field of a row: where the keyboard goes after a row is added or removed. */
const focusName = async (index: number) => {
  await nextTick()

  const names = root.value?.querySelectorAll<HTMLInputElement>('.amst-welcome-rooms__name input')

  names?.[Math.min(index, names.length - 1)]?.focus()
}

const addRoomType = () => {
  store.addRoomType()
  void focusName(form.value.room_types.length - 1)
}

/** The row that takes the removed one's place, or the one above when the last went. */
const removeRoomType = (index: number) => {
  store.removeRoomType(index)
  void focusName(index)
}
</script>

<style scoped lang="scss">
// Rooms Step
.amst-welcome-rooms {
  // Row: the name takes what the numbers leave
  &__row {
    display: grid;
    grid-template-columns: minmax(0, 2fr) repeat(3, minmax(0, 1fr)) 32px;
    gap: 12px;
    align-items: start;

    // Single Unit: no units column
    &--single {
      grid-template-columns: minmax(0, 2fr) repeat(2, minmax(0, 1fr)) 32px;
    }

    // Head: sits close to the first row, each label on one line
    &--head {
      margin-bottom: -8px;
      align-items: center;
      white-space: nowrap;
    }
  }

  // Narrow: the name on its own line with the remove button, the numbers side by side below,
  // each with its own label (decided by this table's width, like the labels are)
  &--narrow &__row {
    grid-template-columns: repeat(3, minmax(0, 1fr)) 32px;
    // Room above each field for the label that sits on its border
    row-gap: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--theme-divider);

    // Single Unit: two numbers
    &--single {
      grid-template-columns: repeat(2, minmax(0, 1fr)) 32px;
    }
  }

  &--narrow &__name {
    grid-column: 1 / -2;
    grid-row: 1;
  }

  &--narrow &__remove {
    grid-column: -2 / -1;
    grid-row: 1;
  }

  &--narrow &__number {
    grid-row: 2;
  }

  // Compact: one number per line, under the name
  &--compact &__row,
  &--compact &__row--single {
    grid-template-columns: minmax(0, 1fr) 32px;
  }

  &--compact &__number {
    grid-column: 1 / -2;
    grid-row: auto;
  }

  // Help
  &__help {
    padding: 0;
    border: 0;
    background: none;
  }

  // Remove
  &__remove {
    display: flex;
    align-items: center;
    min-height: 40px;
  }
}
</style>
