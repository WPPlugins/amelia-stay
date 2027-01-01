import type { RouteLocationNormalized, RouteLocationRaw, RouteRecordRaw } from 'vue-router'
import {
  WP_AMELIA_STAY_DASHBOARD_PAGE,
  VIEW_DASHBOARD_PAGE,
  VIEW_WELCOME_AI_PAGE,
  VIEW_WELCOME_MANUAL_PAGE,
  VIEW_WELCOME_MANUAL_PAGE_PAGE,
  VIEW_WELCOME_MANUAL_POLICY_PAGE,
  VIEW_WELCOME_MANUAL_PRICES_PAGE,
  VIEW_WELCOME_MANUAL_PROPERTY_PAGE,
  VIEW_WELCOME_MANUAL_ROOMS_PAGE,
  VIEW_WELCOME_MANUAL_WELCOME_PAGE,
  VIEW_WELCOME_PAGE,
} from '@admin/constants/pages'

/** Whether the page was rendered with a property (`AssetManager::current_property()`). */
export const hasCurrentProperty = (): boolean =>
  !!window.ameliaStayAdmin?.windowSettings?.currentProperty

/** A site without a property has nothing to show on the dashboard: it is set up first. */
export const dashboardEntryRedirect = (hasProperty: boolean): true | RouteLocationRaw =>
  hasProperty ? true : { name: VIEW_WELCOME_PAGE, replace: true }

/**
 * A site that already has a property is not set up again. Checked only when the welcome page is
 * entered, so the page that just created the property keeps showing its result. The wizard's last
 * step (the booking page) works on the property that exists: it stays open.
 */
export const welcomeEntryRedirect = (
  hasProperty: boolean,
  target?: Pick<RouteLocationNormalized, 'name'>,
): true | RouteLocationRaw =>
  hasProperty && target?.name !== VIEW_WELCOME_MANUAL_PAGE_PAGE
    ? { name: VIEW_DASHBOARD_PAGE, replace: true }
    : true

/**
 * Where an admin page opened on a site without a property goes instead: the welcome page, which
 * lives on the dashboard's admin page (a full page load). Nothing in the plugin works before a
 * property exists and it is created only there. The dashboard redirects within its own routes.
 * Null when the page may open.
 */
export const setupFirstUrl = (
  adminPage: string | undefined,
  hasProperty: boolean,
  href: string,
): string | null => {
  if (hasProperty || !adminPage || adminPage === WP_AMELIA_STAY_DASHBOARD_PAGE) {
    return null
  }

  const url = new URL(href)

  url.searchParams.set('page', WP_AMELIA_STAY_DASHBOARD_PAGE)
  url.hash = '#/welcome'

  return url.toString()
}

/** The manual wizard's steps, in order, each a child route of the manual setup. */
const manualStepRoutes: RouteRecordRaw[] = [
  {
    path: 'welcome',
    name: VIEW_WELCOME_MANUAL_WELCOME_PAGE,
    component: () => import('../views/welcome/manual/steps/StepWelcome.vue'),
  },
  {
    path: 'property',
    name: VIEW_WELCOME_MANUAL_PROPERTY_PAGE,
    component: () => import('../views/welcome/manual/steps/StepProperty.vue'),
  },
  {
    path: 'rooms',
    name: VIEW_WELCOME_MANUAL_ROOMS_PAGE,
    component: () => import('../views/welcome/manual/steps/StepRooms.vue'),
  },
  {
    path: 'prices',
    name: VIEW_WELCOME_MANUAL_PRICES_PAGE,
    component: () => import('../views/welcome/manual/steps/StepPrices.vue'),
  },
  {
    path: 'policy',
    name: VIEW_WELCOME_MANUAL_POLICY_PAGE,
    component: () => import('../views/welcome/manual/steps/StepPolicy.vue'),
  },
  {
    path: 'page',
    name: VIEW_WELCOME_MANUAL_PAGE_PAGE,
    component: () => import('../views/welcome/manual/steps/StepBookingPage.vue'),
  },
]

export const welcomeRoutes: RouteRecordRaw[] = [
  {
    path: '/welcome',
    component: () => import('../views/welcome/WelcomePage.vue'),
    beforeEnter: (to) => welcomeEntryRedirect(hasCurrentProperty(), to),
    children: [
      {
        path: '',
        name: VIEW_WELCOME_PAGE,
        component: () => import('../views/welcome/WelcomeChoice.vue'),
      },
      {
        path: 'ai',
        name: VIEW_WELCOME_AI_PAGE,
        component: () => import('../views/welcome/ai/WelcomeAiSetup.vue'),
      },
      {
        path: 'manual',
        name: VIEW_WELCOME_MANUAL_PAGE,
        component: () => import('../views/welcome/manual/WelcomeManualSetup.vue'),
        redirect: { name: VIEW_WELCOME_MANUAL_WELCOME_PAGE },
        children: manualStepRoutes,
      },
    ],
  },
]
