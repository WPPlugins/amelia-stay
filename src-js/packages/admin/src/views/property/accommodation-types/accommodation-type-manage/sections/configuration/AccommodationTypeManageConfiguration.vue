<template>
  <!-- Accommodation Type Manage Configuration -->
  <AmForm
    class="amst-accommodation-type-manage-form amst-accommodation-type-configuration"
    @submit.prevent
  >
    <!-- Base Occupancy -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.baseOccupancy')"
      :error="errors.base_occupancy"
      :tooltip="t('property.accommodationTypes.manage.tooltips.baseOccupancy')"
      force-has-value
    >
      <AmInputNumber
        :model-value="form.base_occupancy"
        :min="1"
        :step="1"
        step-strictly
        full-width
        @update:model-value="setNumberFieldValue('base_occupancy', $event, form.base_occupancy)"
        @change="touchNumberField('base_occupancy')"
        @blur="touchNumberField('base_occupancy')"
      />
    </AmFormItem>
    <!-- /Base Occupancy -->

    <!-- Max Occupancy -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.maxOccupancy')"
      :error="errors.max_occupancy"
      :tooltip="t('property.accommodationTypes.manage.tooltips.maxOccupancy')"
      force-has-value
    >
      <AmInputNumber
        :model-value="form.max_occupancy"
        :min="1"
        :step="1"
        step-strictly
        full-width
        @update:model-value="setNumberFieldValue('max_occupancy', $event, form.max_occupancy)"
        @change="touchNumberField('max_occupancy')"
        @blur="touchNumberField('max_occupancy')"
      />
    </AmFormItem>
    <!-- /Max Occupancy -->

    <!-- Max Adults -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.maxAdults')"
      :error="errors.max_adults"
      force-has-value
    >
      <AmInputNumber
        :model-value="form.max_adults"
        :min="1"
        :step="1"
        step-strictly
        full-width
        @update:model-value="setNumberFieldValue('max_adults', $event, form.max_adults)"
        @change="touchNumberField('max_adults')"
        @blur="touchNumberField('max_adults')"
      />
    </AmFormItem>
    <!-- /Max Adults -->

    <!-- Max Children -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.maxChildren')"
      :error="errors.max_children"
      force-has-value
    >
      <AmInputNumber
        :model-value="form.max_children"
        :min="0"
        :step="1"
        step-strictly
        full-width
        @update:model-value="setNumberFieldValue('max_children', $event, form.max_children)"
        @change="touchNumberField('max_children')"
        @blur="touchNumberField('max_children')"
      />
    </AmFormItem>
    <!-- /Max Children -->

    <!-- Size -->
    <AmFormItem
      :label="t(`property.accommodationTypes.manage.fields.size.${roomSizeUnit}`)"
      :error="errors.size"
    >
      <AmInput
        :model-value="form.size"
        @update:model-value="setSizeField"
        @change="trimSizeField"
        @blur="touchField('size')"
      />
    </AmFormItem>
    <!-- /Size -->

    <!-- Prep Nights Before Arrival -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.prepNightsBeforeArrival')"
      :error="errors.buffer_nights_before"
      :tooltip="t('property.accommodationTypes.manage.tooltips.prepNightsBeforeArrival')"
      force-has-value
    >
      <AmInputNumber
        :model-value="form.buffer_nights_before"
        :min="0"
        :max="30"
        :step="1"
        step-strictly
        full-width
        @update:model-value="
          setNumberFieldValue('buffer_nights_before', $event, form.buffer_nights_before)
        "
        @change="touchNumberField('buffer_nights_before')"
        @blur="touchNumberField('buffer_nights_before')"
      />
    </AmFormItem>
    <!-- /Prep Nights Before Arrival -->

    <!-- Turnover Nights After Departure -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.turnoverNightsAfterDeparture')"
      :error="errors.buffer_nights_after"
      :tooltip="t('property.accommodationTypes.manage.tooltips.turnoverNightsAfterDeparture')"
      force-has-value
    >
      <AmInputNumber
        :model-value="form.buffer_nights_after"
        :min="0"
        :max="30"
        :step="1"
        step-strictly
        full-width
        @update:model-value="
          setNumberFieldValue('buffer_nights_after', $event, form.buffer_nights_after)
        "
        @change="touchNumberField('buffer_nights_after')"
        @blur="touchNumberField('buffer_nights_after')"
      />
    </AmFormItem>
    <!-- /Turnover Nights After Departure -->

    <!-- Bed Configurations -->
    <div
      class="amst-accommodation-type-configuration__beds am-flex am-flex-direction-column am-gap-24 am-p-16"
    >
      <span class="medium-16">
        {{ t('property.accommodationTypes.manage.fields.bedConfigurations') }}
      </span>

      <!-- Bed Rows -->
      <div
        class="amst-accommodation-type-configuration__beds__rows am-flex am-flex-direction-column am-gap-16"
      >
        <!-- Bed Row -->
        <div
          v-for="(bed, index) in form.beds"
          :key="bed.id"
          class="amst-accommodation-type-configuration__beds__row am-flex am-flex-direction-column am-gap-16"
        >
          <!-- Bed Type -->
          <AmFormItem
            :label="t('property.accommodationTypes.manage.fields.bedType')"
            :error="index === 0 ? errors.beds : ''"
            force-has-value
          >
            <AmSelect
              :model-value="bed.type"
              full-width
              @update:model-value="setBedType(bed.id, $event)"
            >
              <AmOption
                v-for="option in getBedTypeOptions(bed.id)"
                :key="option.value"
                :value="option.value"
                :label="option.label"
              />
            </AmSelect>
          </AmFormItem>
          <!-- /Bed Type -->

          <!-- Quantity And Remove -->
          <div class="amst-accommodation-type-configuration__beds__row__actions">
            <!-- Quantity -->
            <AmFormItem
              :label="t('property.accommodationTypes.manage.fields.bedQuantity')"
              force-has-value
            >
              <AmInputNumber
                :model-value="bed.count"
                :min="1"
                :step="1"
                step-strictly
                full-width
                @update:model-value="setBedCount(bed.id, $event)"
              />
            </AmFormItem>
            <!-- /Quantity -->

            <!-- Remove Bed -->
            <AmButtonAction
              class="amst-accommodation-type-configuration__beds__remove"
              icon-start="trash-bin"
              priority="danger"
              :disabled="form.beds.length <= 1"
              @click="removeBed(bed.id)"
            />
            <!-- /Remove Bed -->
          </div>
          <!-- /Quantity And Remove -->
        </div>
        <!-- /Bed Row -->
      </div>
      <!-- /Bed Rows -->

      <!-- Add Bed -->
      <AmButtonAction
        class="amst-accommodation-type-configuration__beds__add"
        icon-start="plus"
        type="border"
        :disabled="!canAddBed"
        @click="addBed"
      >
        {{ t('property.accommodationTypes.manage.fields.addBed') }}
      </AmButtonAction>
      <!-- /Add Bed -->
    </div>
    <!-- /Bed Configurations -->
  </AmForm>
  <!-- /Accommodation Type Manage Configuration -->
</template>

<script setup lang="ts">
import { useAccommodationTypeManageStore } from '@admin/stores/pages/property/accommodationTypeManageStore'

const { t } = useI18n()

const accommodationTypeManageStore = useAccommodationTypeManageStore()
const { canAddBed, errors, form } = storeToRefs(accommodationTypeManageStore)
const {
  addBed,
  removeBed,
  setBedCount,
  setBedType,
  setFieldValue,
  setNumberFieldValue,
  touchField,
  touchNumberField,
} = accommodationTypeManageStore
const { getRoomSizeUnit } = utilRoomSize()

const roomSizeUnit = computed(() => getRoomSizeUnit())

const bedTypeOptions = computed(() =>
  accommodationTypeManageStore.bedTypes.map((value) => ({
    value,
    label: t(`property.accommodationTypes.bedTypeLabels.${value}`),
  })),
)

const getBedTypeOptions = (bedId: string) => {
  const selectedTypes = new Set(
    form.value.beds.filter((bed) => bed.id !== bedId).map((bed) => bed.type),
  )

  return bedTypeOptions.value.filter((option) => !selectedTypes.has(option.value))
}

const setSizeField = (value: string | number | null | undefined) => {
  setFieldValue('size', String(value ?? ''))
}

const trimSizeField = () => {
  setFieldValue('size', form.value.size.trim())
}
</script>

<style lang="scss" scoped>
// Configuration
.amst-accommodation-type-configuration {
  // Beds
  &__beds {
    border: 1px solid var(--theme-divider);
    border-radius: 8px;

    // Tablet & Up
    @include tablet-and-up {
      grid-column: 1 / -1;
    }

    // Row
    &__row {
      // Mobile Divider
      & + & {
        border-top: 1px solid var(--theme-divider);
        padding-top: 16px;
      }

      // Tablet & Up
      @include tablet-and-up {
        align-items: center;
        display: grid;
        gap: 8px;
        grid-template-columns: minmax(0, 1fr) 160px 40px;

        & + & {
          border-top: 0;
          padding-top: 0;
        }
      }

      // Actions
      &__actions {
        align-items: flex-start;
        display: grid;
        gap: 8px;
        grid-template-columns: minmax(0, 1fr) 40px;

        // Tablet & Up
        @include tablet-and-up {
          display: contents;
        }
      }
    }

    // Remove
    &__remove {
      height: 40px;
      margin-top: 0;

      // Tablet & Up
      @include tablet-and-up {
        margin-top: 0;
      }
    }

    // Add
    &__add {
      width: 100%;

      // Tablet & Up
      @include tablet-and-up {
        width: max-content;
      }
    }
  }
}
</style>
