import type { Ref } from 'vue'
import type { WelcomeAiPatch } from '@admin/types/welcome'
import { useWelcomeAiStore } from '@admin/stores/pages/welcome/welcomeAiStore'

/**
 * Local state of one Welcome AI setup step card.
 *
 * - `local` starts as a copy of the step's draft values and is what the form edits.
 * - Every edit is turned into a step patch; it is emitted only when it changed and is sendable
 *   (`toPatch` returns null for values the platform schema would reject, e.g. an empty name).
 * - Server updates re-sync `local`, except while this step has an unsent or in-flight patch, so a
 *   reply never overwrites what the user is still typing.
 * - Edits that cannot be sent are reported to the store as unsaved: the platform does not have
 *   them, so the step's "Looks good" and Confirm wait until they are fixed or removed. An update
 *   that leaves this step as it was does not re-sync them away; a change to the step itself (a
 *   chat reply) is newer and replaces them.
 */
export const useWelcomeAiCard = <T>(options: {
  stepId: () => string
  source: () => T
  toPatch: (value: T) => WelcomeAiPatch | null
  validate?: (value: T) => boolean
  onChange: (patch: WelcomeAiPatch) => void
  onValidity: (valid: boolean) => void
}) => {
  const store = useWelcomeAiStore()
  const clone = (value: T): T => JSON.parse(JSON.stringify(value)) as T

  const local = ref(clone(options.source())) as Ref<T>

  let lastPatch = JSON.stringify(options.toPatch(local.value))

  const reportValidity = (value: T) => {
    const sendable = options.toPatch(value) !== null

    options.onValidity(sendable && (options.validate ? options.validate(value) : true))

    // Unsaved: the user changed something the platform cannot take yet. Values as they came from
    // the platform are not the user's unsaved edits.
    store.setStepUnsaved(
      options.stepId(),
      !sendable && JSON.stringify(value) !== JSON.stringify(options.source()),
    )
  }

  // The source and whether this step has a patch waiting or on its way. Watching both means the
  // card is reconciled once its last patch is over: an update that arrived meanwhile (a chat reply
  // that changed this step, or the draft staying as it was because the patch failed) was skipped
  // then and is applied now.
  watch(
    () => [options.source(), store.isStepPatching(options.stepId())] as const,
    ([value, isPatching], [previous]) => {
      if (isPatching) {
        return
      }

      if (
        store.isStepUnsaved(options.stepId()) &&
        JSON.stringify(value) === JSON.stringify(previous)
      ) {
        return
      }

      if (JSON.stringify(value) !== JSON.stringify(local.value)) {
        local.value = clone(value)
        lastPatch = JSON.stringify(options.toPatch(local.value))
      }
    },
    { deep: true },
  )

  watch(
    local,
    (value) => {
      reportValidity(value)

      const patch = options.toPatch(value)

      if (patch === null) {
        // Whatever was waiting to go for this step carried a value typed on the way here: dropped,
        // and the next sendable value is sent even if it is the one the platform already has.
        store.cancelPatch(options.stepId())
        lastPatch = ''

        return
      }

      const json = JSON.stringify(patch)

      if (json === lastPatch) {
        return
      }

      lastPatch = json
      options.onChange(patch)
    },
    { deep: true },
  )

  onBeforeUnmount(() => {
    // A closed card's edits are gone with it: nothing is left unsaved or being typed.
    store.setStepUnsaved(options.stepId(), false)
    store.endTyping(options.stepId())
  })

  reportValidity(local.value)

  return { local }
}
