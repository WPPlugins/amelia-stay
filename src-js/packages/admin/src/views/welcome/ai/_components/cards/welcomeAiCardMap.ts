import type { Component } from 'vue'
import WelcomeAiCardProperty from './WelcomeAiCardProperty.vue'
import WelcomeAiCardRoomTypes from './WelcomeAiCardRoomTypes.vue'
import WelcomeAiCardPrices from './WelcomeAiCardPrices.vue'
import WelcomeAiCardPolicies from './WelcomeAiCardPolicies.vue'
import WelcomeAiCardTaxes from './WelcomeAiCardTaxes.vue'

/** The form of each step that has one; the review is in the chat, not in the panel. */
export const WELCOME_AI_CARDS: Readonly<Record<string, Component>> = {
  property: WelcomeAiCardProperty,
  room_types: WelcomeAiCardRoomTypes,
  prices: WelcomeAiCardPrices,
  policies: WelcomeAiCardPolicies,
  taxes: WelcomeAiCardTaxes,
}

export const WELCOME_AI_CARD_STEPS: readonly string[] = Object.keys(WELCOME_AI_CARDS)

/** Steps seeded from a template: their values are starting points until the user accepts them. */
export const WELCOME_AI_TEMPLATE_STEPS: readonly string[] = [
  'room_types',
  'prices',
  'policies',
  'taxes',
]
