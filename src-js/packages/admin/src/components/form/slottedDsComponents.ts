import { AmInput as BaseAmInput, AmSelect as BaseAmSelect } from 'amelia-booking-ui'
import type { VNode } from 'vue'

type Slot = () => VNode[]

type WithTemplateSlots<
  Component extends abstract new () => { $slots: unknown },
  Slots,
> = new () => Omit<InstanceType<Component>, '$slots'> & { $slots: Slots }

/*
 * amelia-booking-ui implements these named slots and declares them in its generated .d.ts,
 * but vue-tsc does not pick them up when the components are used in templates. Import these
 * re-typed components instead of the global ones whenever a template fills a named slot.
 */
export const AmInput = BaseAmInput as WithTemplateSlots<
  typeof BaseAmInput,
  { prefix?: Slot; suffix?: Slot }
>

export const AmSelect = BaseAmSelect as WithTemplateSlots<
  typeof BaseAmSelect,
  { prefix?: Slot; header?: Slot; empty?: Slot; footer?: Slot; default?: Slot }
>
