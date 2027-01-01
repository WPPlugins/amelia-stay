import type { AiSetupDraft, AiSetupPropertyType, ManualSetupPolicy } from '@ameliastay/shared'
import { PROPERTY_TYPES } from '../ai/_components/cards/welcomeAiCardProperty'
import {
  DEFAULT_POLICY,
  MANUAL_LIMITS,
  MANUAL_POLICIES,
  MANUAL_STEPS,
  copyManualForm,
  type WelcomeManualForm,
  type WelcomeManualRoomType,
  type WelcomeManualStep,
} from './welcomeManualForm'
import { manualFormFromAiDraft, type ManualFromAiOptions } from './welcomeManualFromAi'

/**
 * What the owner typed in the manual setup form, kept until the setup is done or the owner starts
 * again with an empty form: in memory while the admin page stays open (Back to the choice and
 * back), and in the browser's storage across a reload or a visit to another admin page.
 *
 * Storage is optional: blocked or full, the form works as before and the draft lives in memory.
 */

/**
 * Bumped when the stored shape changes. Version 1 (one form, with a tax) is read and brought up
 * to date; anything else is dropped.
 */
const DRAFT_VERSION = 2
const DRAFT_VERSION_LEGACY = 1

/** What is kept: the form and the step the owner was on. */
export interface WelcomeManualDraft {
  form: WelcomeManualForm
  step: WelcomeManualStep
}

const KEY_PREFIX = 'amst:welcome:manual-draft'

/** Where the draft is stored, per site and per WordPress user. */
export interface ManualDraftScope {
  /** The WordPress user; the draft is kept in memory only without one. */
  userId?: number | null
  /** The site's REST root: sites of a multisite network can share the browser's origin. */
  siteUrl?: string | null
}

/** The draft of this page load: Back to the choice and back again shows the same values. */
let sessionDraft: WelcomeManualDraft | null = null

/** The assistant's draft "Continue manually" left for the form that opens next. */
let handedOver: AiSetupDraft | null = null

/**
 * The form the assistant's draft opened last, as it was then: a draft still equal to it holds
 * nothing the owner typed, so a later hand-over may replace it.
 */
let lastCarried: WelcomeManualForm | null = null

/** The storage key, or null when the draft must not be stored (no signed-in user). */
export const manualDraftKey = (scope: ManualDraftScope): string | null =>
  scope.userId && scope.userId > 0 ? `${KEY_PREFIX}:${scope.userId}:${scope.siteUrl ?? ''}` : null

/** The browser's storage; blocked storage throws on access, not only on use. */
const browserStorage = (): Storage | null => {
  try {
    return globalThis.localStorage ?? null
  } catch {
    return null
  }
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
  typeof value === 'object' && value !== null && !Array.isArray(value)

const isString = (value: unknown): value is string => typeof value === 'string'

/** A cleared number field is NaN in the form and null once stored. */
const numberOf = (value: unknown): number | undefined => {
  if (value === null) {
    return Number.NaN
  }

  return typeof value === 'number' ? value : undefined
}

const propertyTypeOf = (value: unknown): AiSetupPropertyType | null | undefined => {
  if (value === null) {
    return null
  }

  return PROPERTY_TYPES.find((type) => type === value)
}

const STRING_PROPERTY_FIELDS = ['name', 'address', 'country_code', 'timezone', 'currency'] as const

/**
 * The property as stored; a version 1 draft has no notification email (blank) and had a city and
 * check-in hours the form no longer asks for (dropped: the plugin's defaults apply).
 */
const parseProperty = (value: unknown, legacy: boolean): WelcomeManualForm['property'] | null => {
  if (!isRecord(value) || !STRING_PROPERTY_FIELDS.every((key) => isString(value[key]))) {
    return null
  }

  const type = propertyTypeOf(value.type)
  const email = legacy ? '' : value.notification_email

  if (type === undefined || !isString(email)) {
    return null
  }

  return {
    name: value.name as string,
    type,
    address: value.address as string,
    country_code: value.country_code as string,
    timezone: value.timezone as string,
    currency: value.currency as string,
    notification_email: email,
  }
}

/** A version 1 room type had no base occupancy: two guests, or fewer when it holds fewer. */
const parseRoomType = (value: unknown, legacy: boolean): WelcomeManualRoomType | null => {
  if (!isRecord(value) || !isString(value.name) || !isString(value.price)) {
    return null
  }

  const maxOccupancy = numberOf(value.max_occupancy)
  const units = numberOf(value.units)
  const baseOccupancy = legacy
    ? Math.min(2, Math.max(1, Number.isInteger(maxOccupancy) ? (maxOccupancy as number) : 2))
    : numberOf(value.base_occupancy)

  if (maxOccupancy === undefined || units === undefined || baseOccupancy === undefined) {
    return null
  }

  return {
    name: value.name,
    max_occupancy: maxOccupancy,
    base_occupancy: baseOccupancy,
    units,
    price: value.price,
  }
}

const parseRoomTypes = (value: unknown, legacy: boolean): WelcomeManualRoomType[] | null => {
  if (!Array.isArray(value) || !value.length || value.length > MANUAL_LIMITS.roomTypes) {
    return null
  }

  const rooms = value.map((room) => parseRoomType(room, legacy))

  return rooms.every((room) => room !== null) ? (rooms as WelcomeManualRoomType[]) : null
}

/** A version 1 draft had no preset: the default. */
const parsePolicy = (value: unknown, legacy: boolean): ManualSetupPolicy | null => {
  if (legacy) {
    return DEFAULT_POLICY
  }

  return MANUAL_POLICIES.find((policy) => policy === value) ?? null
}

/** A version 1 draft was one form: the property step, where its values are. */
const parseStep = (value: unknown, legacy: boolean): WelcomeManualStep | null => {
  if (legacy) {
    return 'property'
  }

  return MANUAL_STEPS.find((step) => step === value) ?? null
}

/**
 * A stored draft rebuilt field by field, or null when it does not fit the form as it is now (a
 * draft of an unknown build, or anything else): such a draft is dropped, the form starts empty.
 * A version 1 draft (the one-page form) is brought up to date with the new fields' defaults.
 */
export const parseManualDraft = (stored: unknown): WelcomeManualDraft | null => {
  if (!isRecord(stored) || !isRecord(stored.form)) {
    return null
  }

  const legacy = stored.v === DRAFT_VERSION_LEGACY

  if (!legacy && stored.v !== DRAFT_VERSION) {
    return null
  }

  const property = parseProperty(stored.form.property, legacy)
  const roomTypes = parseRoomTypes(stored.form.room_types, legacy)
  const policy = parsePolicy(stored.form.policy, legacy)
  const step = parseStep(stored.step, legacy)

  return property && roomTypes && policy && step
    ? { form: { property, room_types: roomTypes, policy }, step }
    : null
}

/** Whether the form holds nothing but what a fresh form starts with. */
export const isPristineManualForm = (form: WelcomeManualForm, fresh: WelcomeManualForm): boolean =>
  JSON.stringify(form) === JSON.stringify(fresh)

const copyDraft = (draft: WelcomeManualDraft): WelcomeManualDraft => ({
  form: copyManualForm(draft.form),
  step: draft.step,
})

const readStoredDraft = (key: string | null): WelcomeManualDraft | null => {
  const storage = browserStorage()

  if (!key || !storage) {
    return null
  }

  try {
    const raw = storage.getItem(key)

    if (raw === null) {
      return null
    }

    const draft = parseManualDraft(JSON.parse(raw))

    if (!draft) {
      storage.removeItem(key)
    }

    return draft
  } catch {
    return null
  }
}

/**
 * The draft to continue with: the one of this page load, else the stored one. Null when there is
 * none, or it holds nothing the owner typed.
 */
export const loadManualDraft = (
  scope: ManualDraftScope,
  fresh: WelcomeManualForm,
): WelcomeManualDraft | null => {
  const draft = sessionDraft ? copyDraft(sessionDraft) : readStoredDraft(manualDraftKey(scope))

  return draft && !isPristineManualForm(draft.form, fresh) ? draft : null
}

/** Forgets the draft, in memory and in storage. */
export const clearManualDraft = (scope: ManualDraftScope) => {
  const key = manualDraftKey(scope)
  const storage = browserStorage()

  sessionDraft = null
  handedOver = null
  lastCarried = null

  if (!key || !storage) {
    return
  }

  try {
    storage.removeItem(key)
  } catch {
    // Nothing stored that could be removed.
  }
}

/**
 * Keeps the form as it is now and the step the owner is on; a form with nothing typed in it is
 * not a draft.
 */
export const saveManualDraft = (
  scope: ManualDraftScope,
  form: WelcomeManualForm,
  fresh: WelcomeManualForm,
  step: WelcomeManualStep = 'property',
) => {
  if (isPristineManualForm(form, fresh)) {
    clearManualDraft(scope)

    return
  }

  sessionDraft = { form: copyManualForm(form), step }

  const key = manualDraftKey(scope)
  const storage = browserStorage()

  if (!key || !storage) {
    return
  }

  try {
    storage.setItem(key, JSON.stringify({ v: DRAFT_VERSION, ...sessionDraft }))
  } catch {
    // Storage full or blocked: the draft stays in memory for this page load.
  }
}

/**
 * "Continue manually" in the AI setup: leaves the assistant's draft for the manual form that opens
 * next. Null (no session, nothing described yet) hands over nothing.
 */
export const handOverAiDraft = (draft: AiSetupDraft | null) => {
  handedOver = draft
}

/** Whether "Continue manually" left a draft the manual form has not opened yet. */
export const hasPendingHandOver = (): boolean => handedOver !== null

/** Where the values a manual form opens with came from. */
export type ManualDraftSource = 'typed' | 'assistant'

/**
 * What the manual form opens with. A draft the owner typed comes first: the assistant's draft
 * never replaces it. Without one (or with one that is still exactly what the assistant's draft
 * opened last time, untouched), a draft handed over by the AI setup opens the form and is kept
 * like any other draft, so Back or a reload does not lose it. Null: a fresh form.
 */
export const openManualDraft = (
  scope: ManualDraftScope,
  fresh: WelcomeManualForm,
  options: ManualFromAiOptions = {},
): { form: WelcomeManualForm; step: WelcomeManualStep; source: ManualDraftSource } | null => {
  const aiDraft = handedOver

  // Taken once: a later visit from the choice page is not a hand-over.
  handedOver = null

  const typed = loadManualDraft(scope, fresh)
  const carried = aiDraft ? manualFormFromAiDraft(aiDraft, fresh, options) : null
  const isUntouched = !!typed && !!lastCarried && isPristineManualForm(typed.form, lastCarried)

  if (carried && !isPristineManualForm(carried, fresh) && (!typed || isUntouched)) {
    saveManualDraft(scope, carried, fresh, 'property')
    lastCarried = copyManualForm(carried)

    return { form: carried, step: 'property', source: 'assistant' }
  }

  return typed ? { form: typed.form, step: typed.step, source: 'typed' } : null
}
