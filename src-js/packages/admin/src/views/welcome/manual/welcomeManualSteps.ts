import type { RouteRecordNameGeneric } from 'vue-router'
import {
  VIEW_WELCOME_MANUAL_PAGE_PAGE,
  VIEW_WELCOME_MANUAL_POLICY_PAGE,
  VIEW_WELCOME_MANUAL_PRICES_PAGE,
  VIEW_WELCOME_MANUAL_PROPERTY_PAGE,
  VIEW_WELCOME_MANUAL_ROOMS_PAGE,
  VIEW_WELCOME_MANUAL_WELCOME_PAGE,
} from '@admin/constants/pages'
import { MANUAL_STEPS, type WelcomeManualStep } from './welcomeManualForm'

/** Each step's route name. */
const ROUTE_OF_STEP: Record<WelcomeManualStep, string> = {
  welcome: VIEW_WELCOME_MANUAL_WELCOME_PAGE,
  property: VIEW_WELCOME_MANUAL_PROPERTY_PAGE,
  rooms: VIEW_WELCOME_MANUAL_ROOMS_PAGE,
  prices: VIEW_WELCOME_MANUAL_PRICES_PAGE,
  policy: VIEW_WELCOME_MANUAL_POLICY_PAGE,
  page: VIEW_WELCOME_MANUAL_PAGE_PAGE,
}

export const manualStepRoute = (step: WelcomeManualStep): string => ROUTE_OF_STEP[step]

/** The step a route shows, or null for a route that is not one of the wizard's. */
export const manualStepOfRoute = (name: RouteRecordNameGeneric): WelcomeManualStep | null =>
  MANUAL_STEPS.find((step) => ROUTE_OF_STEP[step] === name) ?? null
