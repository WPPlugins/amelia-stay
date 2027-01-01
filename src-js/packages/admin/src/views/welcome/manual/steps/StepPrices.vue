<template>
  <FormSection>
    <div class="amst-welcome-prices am-flex am-flex-direction-column am-gap-12">
      <!-- Head -->
      <div class="amst-welcome-prices__row amst-welcome-prices__row--head">
        <span class="medium-12 text-secondary">{{ t('welcome.manual.sections.roomType') }}</span>
        <span class="medium-12 text-secondary">
          {{ t('welcome.manual.basePrice', { currency: form.property.currency }) }}
        </span>
      </div>
      <!-- /Head -->

      <!-- Rows -->
      <div v-for="(room, index) in form.room_types" :key="index" class="amst-welcome-prices__row">
        <div class="am-flex am-flex-direction-column am-gap-2">
          <span class="medium-14">{{ room.name || t('welcome.manual.unnamedRoomType') }}</span>
          <span class="regular-12 text-secondary">
            {{ t('welcome.manual.priceFor', { count: room.base_occupancy }) }}
          </span>
        </div>
        <!-- Price: the column head names it; the field shows the currency and takes digits only -->
        <AmFormItem v-bind="store.infoFor(roomTypeField(index, 'price'))">
          <AmInput
            v-model="room.price"
            inputmode="decimal"
            :aria-label="
              t('welcome.manual.priceOf', {
                name: room.name || t('welcome.manual.unnamedRoomType'),
              })
            "
            @beforeinput="refuseNonAmountInput"
          >
            <template #suffix>
              <span class="regular-14 text-secondary">{{ form.property.currency }}</span>
            </template>
          </AmInput>
        </AmFormItem>
        <!-- /Price -->
      </div>
      <!-- /Rows -->

      <span class="regular-12 text-secondary">{{ t('welcome.manual.pricesHint') }}</span>
    </div>
  </FormSection>
</template>

<script setup lang="ts">
import FormSection from '@admin/components/form/FormSection.vue'
// Typed with its slots: the suffix holds the currency.
import { AmInput } from '@admin/components/form/slottedDsComponents'
import { useWelcomeManualStore } from '@admin/stores/pages/welcome/welcomeManualStore'
import { refuseNonAmountInput } from '@admin/utils/pages/welcome/utilWelcomeForm'
import { roomTypeField } from '../welcomeManualForm'

const { t } = useI18n()
const store = useWelcomeManualStore()
const { form } = storeToRefs(store)
</script>

<style scoped lang="scss">
// Prices Step
.amst-welcome-prices {
  // Row
  &__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 200px;
    gap: 12px;
    align-items: center;

    // Mobile
    @container (max-width: 640px) {
      grid-template-columns: minmax(0, 1fr);
      align-items: start;
    }

    // Head
    &--head {
      // Mobile
      @container (max-width: 640px) {
        display: none;
      }
    }
  }
}
</style>
