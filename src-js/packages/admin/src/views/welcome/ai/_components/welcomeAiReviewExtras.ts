import type { AiSetupDraft } from '@ameliastay/shared'
import { isEmailText } from '@admin/utils/pages/welcome/utilWelcomeForm'

export { isEmailText }

/**
 * The platform's limit, mirrored so a value it would refuse is never sent: `Extras` in the Amelia
 * Stay adapter's `schema.ts` (melograno-ai `packages/adapter-ameliastay/src/schema.ts`).
 */
export const SENDER_NAME_MAX = 120

export interface WelcomeAiExtrasForm {
  sender_name: string
  admin_notify_email: string
}

type Extras = AiSetupDraft['extras']

export const toExtrasForm = (extras: Extras): WelcomeAiExtrasForm => ({
  sender_name: extras.sender_name ?? '',
  admin_notify_email: extras.admin_notify_email ?? '',
})

/** Whether the platform accepts the fields. */
export const isExtrasValid = (form: WelcomeAiExtrasForm): boolean =>
  form.sender_name.trim().length <= SENDER_NAME_MAX && isEmailText(form.admin_notify_email)

/**
 * The review's extras as one `patch` of the review step, every field shown (blank = the default:
 * the property name, the WordPress admin email), or null while a value is one the platform
 * refuses. The whole object is sent each time: the store keeps only the latest patch of a step, so
 * a later edit never drops an earlier field that has not reached the platform yet.
 */
export const toExtrasStepPatch = (form: WelcomeAiExtrasForm): { extras: Extras } | null =>
  isExtrasValid(form)
    ? {
        extras: {
          sender_name: form.sender_name.trim() || null,
          admin_notify_email: form.admin_notify_email.trim() || null,
        },
      }
    : null
