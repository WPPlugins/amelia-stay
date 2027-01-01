<template>
  <div class="amst-welcome-ai-rows">
    <!-- Tabs: one room type's form at a time; a type with something to fix is marked -->
    <div
      v-if="local.length > 1"
      class="amst-welcome-ai-rows__tabs"
      role="tablist"
      :aria-label="t('welcome.entities.accommodation_type')"
    >
      <AmButtonAction
        v-for="(row, index) in local"
        :key="row.id"
        role="tab"
        size="xs"
        :type="index === activeIndex ? 'fill' : 'border'"
        :priority="isRowValid(row) ? (index === activeIndex ? 'primary' : 'secondary') : 'danger'"
        :icon-start="isRowValid(row) ? undefined : 'warning'"
        :aria-selected="index === activeIndex"
        @click="activeId = row.id"
      >
        {{ tabLabel(row, index) }}
      </AmButtonAction>
    </div>
    <!-- /Tabs -->

    <!-- Room Type -->
    <div v-for="row in activeRows" :key="row.id" class="amst-welcome-ai-rows__item">
      <!-- Name -->
      <div class="amst-welcome-ai-rows__head">
        <AmFormItem
          class="amst-welcome-ai-rows__grow"
          :label="t('welcome.fields.roomTypeName')"
          :show-info="isNameWrong(row)"
          :info-text="nameInfo(row)"
          info-type="error"
        >
          <AmInput
            v-model="row.name"
            :maxlength="ROOM_TYPE_NAME_MAX"
            :aria-invalid="isNameWrong(row) || undefined"
            :aria-describedby="isNameWrong(row) ? `${fieldId}-${row.id}-name` : undefined"
          />
          <WelcomeAiFieldError
            v-if="isNameWrong(row)"
            :id="`${fieldId}-${row.id}-name`"
            :text="nameInfo(row)"
          />
        </AmFormItem>
        <AmButtonAction
          icon-start="trash-bin"
          icon-only
          priority="secondary"
          type="ghost"
          size="xs"
          :aria-label="t('welcome.ai.card.removeRoomType', { name: row.name })"
          @click="removeRow(activeIndex)"
        />
      </div>
      <!-- /Name -->

      <!-- Guests -->
      <div class="amst-welcome-ai-rows__grid">
        <AmFormItem :label="t('welcome.fields.maxGuests')" force-has-value>
          <AmInputNumber
            :model-value="row.max_occupancy"
            :min="WELCOME_AI_STEPPERS.maxGuests.min"
            :max="WELCOME_AI_STEPPERS.maxGuests.max"
            full-width
            @update:model-value="row.max_occupancy = fromNumberField($event)"
          />
        </AmFormItem>
        <AmFormItem
          :label="t('welcome.fields.baseGuests')"
          :tooltip="t('welcome.ai.card.baseGuestsHint')"
          force-has-value
        >
          <AmInputNumber
            :model-value="row.base_occupancy"
            :min="WELCOME_AI_STEPPERS.baseGuests.min"
            :max="WELCOME_AI_STEPPERS.baseGuests.max"
            full-width
            @update:model-value="row.base_occupancy = fromNumberField($event)"
          />
        </AmFormItem>
        <AmFormItem :label="t('welcome.fields.maxAdults')" force-has-value>
          <AmInputNumber
            :model-value="row.max_adults"
            :min="WELCOME_AI_STEPPERS.maxAdults.min"
            :max="WELCOME_AI_STEPPERS.maxAdults.max"
            full-width
            @update:model-value="row.max_adults = fromNumberField($event)"
          />
        </AmFormItem>
        <AmFormItem :label="t('welcome.fields.maxChildren')" force-has-value>
          <AmInputNumber
            :model-value="row.max_children"
            :min="WELCOME_AI_STEPPERS.maxChildren.min"
            :max="WELCOME_AI_STEPPERS.maxChildren.max"
            full-width
            @update:model-value="row.max_children = fromNumberField($event)"
          />
        </AmFormItem>
      </div>
      <span
        v-if="!isOccupancyValid(row)"
        class="amst-welcome-ai-rows__error regular-12"
        role="alert"
      >
        {{ t('welcome.validation.occupancy') }}
      </span>
      <!-- /Guests -->

      <!-- Beds -->
      <div class="am-flex am-flex-direction-column am-gap-8">
        <span class="medium-12">{{ t('welcome.fields.beds') }}</span>
        <div v-for="(bed, bedIndex) in row.beds" :key="bedIndex" class="amst-welcome-ai-rows__bed">
          <AmSelect
            v-model="bed.type"
            class="amst-welcome-ai-rows__grow"
            :aria-label="t('welcome.fields.bedType')"
          >
            <AmOption
              v-for="type in BED_TYPES"
              :key="type"
              :value="type"
              :label="labelOf(`property.accommodationTypes.bedTypeLabels.${type}`, type)"
            />
          </AmSelect>
          <AmInputNumber
            :model-value="bed.count"
            :min="WELCOME_AI_STEPPERS.bedCount.min"
            :max="WELCOME_AI_STEPPERS.bedCount.max"
            :aria-label="t('welcome.fields.bedCount')"
            @update:model-value="bed.count = fromNumberField($event)"
          />
          <AmButtonAction
            icon-start="close"
            icon-only
            priority="secondary"
            type="ghost"
            size="xs"
            :aria-label="t('welcome.ai.card.removeBed')"
            @click="row.beds.splice(bedIndex, 1)"
          />
        </div>
        <span v-if="!row.beds.length" class="amst-welcome-ai-rows__error regular-12" role="alert">
          {{ t('welcome.validation.bedsRequired') }}
        </span>
        <AmButtonAction
          v-if="row.beds.length < BEDS_MAX"
          class="amst-welcome-ai-rows__add"
          type="ghost"
          size="xs"
          icon-start="plus"
          @click="row.beds.push({ type: 'double', count: 1 })"
        >
          {{ t('welcome.ai.card.addBed') }}
        </AmButtonAction>
      </div>
      <!-- /Beds -->

      <!-- Size -->
      <AmFormItem :label="t('welcome.fields.sizeSqm')" force-has-value>
        <AmInputNumber
          :model-value="row.size_sqm ?? Number.NaN"
          :max="WELCOME_AI_STEPPERS.sizeSqm.max"
          @update:model-value="row.size_sqm = optionalNumber($event)"
        />
      </AmFormItem>
      <!-- /Size -->

      <!-- Amenities: one tag and "+N" keep the field one line high, the rest in the tooltip -->
      <AmFormItem :label="t('welcome.fields.amenities')">
        <AmSelect v-model="row.amenities" multiple filterable collapse-tags collapse-tags-tooltip>
          <AmOption
            v-for="slug in ROOM_AMENITY_SLUGS"
            :key="slug"
            :value="slug"
            :label="labelOf(`property.accommodationTypes.amenityLabels.${slug}`, slug)"
          />
        </AmSelect>
      </AmFormItem>
      <!-- /Amenities -->

      <!-- Custom Amenities -->
      <div class="am-flex am-flex-direction-column am-gap-8">
        <div v-if="row.custom_amenities.length" class="amst-welcome-ai-rows__chips">
          <span
            v-for="(amenity, amenityIndex) in row.custom_amenities"
            :key="amenityIndex"
            class="amst-welcome-ai-rows__chip regular-12"
          >
            {{ amenity }}
            <AmButtonAction
              icon-start="close"
              icon-only
              priority="secondary"
              type="ghost"
              size="xxs"
              :aria-label="t('welcome.ai.card.removeAmenity', { name: amenity })"
              @click="row.custom_amenities.splice(amenityIndex, 1)"
            />
          </span>
        </div>
        <div
          v-if="row.custom_amenities.length < CUSTOM_AMENITIES_MAX"
          class="amst-welcome-ai-rows__bed"
        >
          <AmInput
            v-model="newAmenity[row.id]"
            class="amst-welcome-ai-rows__grow"
            :maxlength="CUSTOM_AMENITY_MAX"
            :placeholder="t('welcome.fields.customAmenity')"
            :aria-label="t('welcome.fields.customAmenity')"
            @keyup.enter="addAmenity(row)"
          />
          <AmButtonAction
            type="ghost"
            size="xs"
            :disabled="!newAmenity[row.id]?.trim()"
            @click="addAmenity(row)"
          >
            {{ t('welcome.ai.card.add') }}
          </AmButtonAction>
        </div>
      </div>
      <!-- /Custom Amenities -->

      <!-- Units -->
      <div class="amst-welcome-ai-rows__grid amst-welcome-ai-rows__grid--units">
        <AmFormItem
          :label="t('welcome.fields.units')"
          :show-info="!isIntegerIn(row.units.count, 1, UNITS_MAX)"
          :info-text="t('welcome.validation.units', { min: 1, max: UNITS_MAX })"
          info-type="error"
          force-has-value
        >
          <AmInputNumber
            :model-value="row.units.count"
            :min="WELCOME_AI_STEPPERS.units.min"
            :max="WELCOME_AI_STEPPERS.units.max"
            full-width
            @update:model-value="row.units.count = fromNumberField($event)"
          />
        </AmFormItem>
        <AmFormItem :label="t('welcome.fields.unitPrefix')">
          <AmInput v-model="row.units.prefix" :maxlength="UNIT_PREFIX_MAX" />
        </AmFormItem>
        <AmFormItem
          :label="t('welcome.fields.unitStart')"
          :tooltip="t('welcome.ai.card.unitStartHint')"
          force-has-value
        >
          <AmInputNumber
            :model-value="row.units.start"
            :max="WELCOME_AI_STEPPERS.unitStart.max"
            full-width
            :placeholder="t('welcome.ai.card.auto')"
            @update:model-value="
              row.units.start = optionalStepperValue($event, WELCOME_AI_STEPPERS.unitStart)
            "
          />
        </AmFormItem>
      </div>
      <span class="text-secondary regular-12">{{ unitRange(row) }}</span>
      <!-- /Units -->
    </div>
    <!-- /Room Type -->

    <!-- Add Room Type -->
    <AmButtonAction
      v-if="local.length < ROOM_TYPES_MAX"
      class="amst-welcome-ai-rows__add"
      type="ghost"
      size="xs"
      icon-start="plus"
      @click="addRow"
    >
      {{ t('welcome.ai.card.addRoomType') }}
    </AmButtonAction>
    <span v-else class="regular-12 text-secondary">
      {{ t('welcome.manual.maxRoomTypes', { max: ROOM_TYPES_MAX }) }}
    </span>
    <!-- /Add Room Type -->
  </div>
</template>

<script setup lang="ts">
import type { WelcomeAiCardEmits, WelcomeAiCardProps } from '@admin/types/welcome'
import { useWelcomeAiCard } from '@admin/composables/useWelcomeAiCard'
import { newWelcomeRowId } from '@admin/utils/pages/welcome/utilWelcomeAi'
import { fromNumberField, isIntegerIn } from '@admin/utils/pages/welcome/utilWelcomeForm'
import {
  BED_TYPES,
  BEDS_MAX,
  CUSTOM_AMENITIES_MAX,
  CUSTOM_AMENITY_MAX,
  ROOM_AMENITY_SLUGS,
  ROOM_TYPE_NAME_MAX,
  ROOM_TYPES_MAX,
  UNIT_PREFIX_MAX,
  UNITS_MAX,
  duplicateRoomTypeNames,
  isOccupancyValid,
  isRoomTypeRowSendable,
  isRoomTypesComplete,
  newRoomTypeRow,
  toRoomTypeRows,
  toRoomTypesPatch,
  type WelcomeAiRoomTypeRow,
} from './welcomeAiCardRoomTypes'
import { WELCOME_AI_STEPPERS, optionalStepperValue } from './welcomeAiStepper'
import WelcomeAiFieldError from './WelcomeAiFieldError.vue'

const props = defineProps<WelcomeAiCardProps>()
const emit = defineEmits<WelcomeAiCardEmits>()

/** Prefix of the ids that tie each field to its error message. */
const fieldId = useId()

const { t } = useI18n()

/** What is typed in each type's "custom amenity" field, by row id. */
const newAmenity = ref<Record<string, string>>({})

const { local } = useWelcomeAiCard({
  stepId: () => props.stepId,
  source: () => toRoomTypeRows(props.draft.room_types),
  toPatch: (rows) => toRoomTypesPatch(rows, props.draft.room_types),
  validate: isRoomTypesComplete,
  onChange: (patch) => emit('change', patch),
  onValidity: (valid) => emit('validity', valid),
})

/** The type whose form is shown; the first one until another is picked (or when it is gone). */
const activeId = ref<string | null>(null)

const activeIndex = computed(() =>
  Math.max(
    0,
    local.value.findIndex((item) => item.id === activeId.value),
  ),
)

/** One row at most: the form below is written for "a row" of the list. */
const activeRows = computed(() => local.value.slice(activeIndex.value, activeIndex.value + 1))

const duplicates = computed(() => duplicateRoomTypeNames(local.value))

/** A catalog label when the site has one, the slug made readable otherwise. */
const labelOf = (key: string, fallback: string) => {
  const translated = t(key)

  return translated === key ? fallback.replaceAll('_', ' ') : translated
}

/** What the form of a type marks as an error, for the tab of a type whose form is not shown. */
const isRowValid = (item: WelcomeAiRoomTypeRow) =>
  isRoomTypeRowSendable(item) &&
  isOccupancyValid(item) &&
  item.beds.length > 0 &&
  !isDuplicate(item.name)

const tabLabel = (item: WelcomeAiRoomTypeRow, index: number) =>
  item.name.trim() || t('welcome.manual.sections.roomTypeNumbered', { number: index + 1 })

const addRow = () => {
  const added = newRoomTypeRow(newWelcomeRowId('rt'))

  local.value.push(added)
  activeId.value = added.id
}

/** The type after the removed one takes its place, the one before when it was the last. */
const removeRow = (index: number) => {
  local.value.splice(index, 1)
  activeId.value = local.value[Math.min(index, local.value.length - 1)]?.id ?? null
}

const isDuplicate = (name: string) => duplicates.value.has(name.trim().toLowerCase())

const isNameWrong = (row: WelcomeAiRoomTypeRow) => !row.name.trim() || isDuplicate(row.name)

const nameInfo = (row: WelcomeAiRoomTypeRow) =>
  row.name.trim() ? t('welcome.validation.duplicateName') : t('welcome.validation.required')

/** A cleared optional field is "not given", not an error; under the minimum it stops there. */
const optionalNumber = (value: number) => {
  const number = optionalStepperValue(value, WELCOME_AI_STEPPERS.sizeSqm)

  return Number.isNaN(number) ? null : number
}

/** "Units 101–108" once the numbering is known, "numbered automatically" before. */
const unitRange = (row: WelcomeAiRoomTypeRow) => {
  if (Number.isNaN(row.units.start) || !isIntegerIn(row.units.count, 1, UNITS_MAX)) {
    return t('welcome.ai.card.unitsAuto')
  }

  const prefix = row.units.prefix.trim()

  return t('welcome.ai.card.unitsRange', {
    first: `${prefix}${row.units.start}`,
    last: `${prefix}${row.units.start + row.units.count - 1}`,
  })
}

const addAmenity = (row: WelcomeAiRoomTypeRow) => {
  const amenity = newAmenity.value[row.id]?.trim()

  if (!amenity || row.custom_amenities.length >= CUSTOM_AMENITIES_MAX) {
    return
  }

  if (!row.custom_amenities.some((item) => item.toLowerCase() === amenity.toLowerCase())) {
    row.custom_amenities.push(amenity)
  }

  newAmenity.value[row.id] = ''
}
</script>

<style scoped lang="scss">
// Card Rows
.amst-welcome-ai-rows {
  display: flex;
  flex-direction: column;
  gap: 12px;

  // Tabs
  &__tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  // Item: the white box of the room type shown
  &__item {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 16px 12px 12px;
    border: 1px solid var(--theme-divider);
    border-radius: 10px;
    background: var(--theme-ground-level-1-foreground);
  }

  // Head: the name beside the remove button
  &__head,
  &__bed {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  // Grow
  &__grow {
    flex: 1;
    min-width: 0;
  }

  // Grid: two number fields per line
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 8px;

    // Units: count, prefix and first number on one line when there is room
    &--units {
      @container ai-step (min-width: 480px) {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }
  }

  // Bed: the count field stays narrow
  &__bed :deep(.el-input-number) {
    width: 110px;
  }

  // Chips
  &__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  // Chip
  &__chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 4px 2px 10px;
    border: 1px solid var(--theme-divider);
    border-radius: 999px;
  }

  // Error
  &__error {
    color: var(--map-status-error-fill-3);
  }

  // Add
  &__add {
    align-self: flex-start;
  }
}
</style>
