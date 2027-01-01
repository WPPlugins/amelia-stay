import { computed, ref, shallowRef } from 'vue'
import type { Ref } from 'vue'

export type FieldErrors<Field extends string> = Partial<Record<Field, string>>

/**
 * Decides which validation errors a form shows.
 *
 * Rules are computed from the form all the time; an error is shown once its field was touched
 * (left, or changed with a control that has no typing phase) or after a failed Save, and it then
 * follows the value. A field in a group, such as rules that compare several fields, is touched with
 * the whole group. A typed value can be held back until the field is left.
 */
export const useFieldFeedback = <Field extends string>(
  validation: Readonly<Ref<FieldErrors<Field>>>,
  groups: readonly (readonly Field[])[] = [],
) => {
  const touchedFields = ref(new Set<Field>()) as Ref<Set<Field>>
  // Fields with typed text that was not committed yet; their rules wait for blur.
  const heldFields = ref(new Set<Field>()) as Ref<Set<Field>>
  const isSubmitted = shallowRef(false)

  const fieldGroup = (field: Field): readonly Field[] =>
    groups.find((group) => group.includes(field)) ?? [field]

  const visibleErrors = computed(() => {
    const visible: FieldErrors<Field> = {}

    ;(Object.keys(validation.value) as Field[]).forEach((field) => {
      const message = validation.value[field]
      const isRevealed = isSubmitted.value || touchedFields.value.has(field)

      if (message && isRevealed && !heldFields.value.has(field)) {
        visible[field] = message
      }
    })

    return visible
  })

  /** Reveal the rules of a field and its group; this also ends a hold. */
  const touch = (field: Field) => {
    fieldGroup(field).forEach((relatedField) => {
      heldFields.value.delete(relatedField)
      touchedFields.value.add(relatedField)
    })
  }

  /** Hide the rules of a field and its group while typed text is not committed. */
  const hold = (field: Field) => {
    fieldGroup(field).forEach((relatedField) => heldFields.value.add(relatedField))
  }

  /** Reveal every rule, as Save does, and report whether the form is valid. */
  const submit = (): boolean => {
    heldFields.value = new Set()
    isSubmitted.value = true

    return Object.values(validation.value).every((message) => !message)
  }

  const reset = () => {
    touchedFields.value = new Set()
    heldFields.value = new Set()
    isSubmitted.value = false
  }

  return { fieldGroup, hold, isSubmitted, reset, submit, touch, visibleErrors }
}
