import { settingsRoutes } from './settingsRoutes'
import {
  dashboardEntryRedirect,
  hasCurrentProperty,
  setupFirstUrl,
  welcomeRoutes,
} from './welcomeRoutes'
import { getLegacyPricingUrl } from './legacyPricingRedirect'
import { withFallbackRoute } from './fallbackRoute'
import {
  getLegacyRestrictionsRedirect,
  legacyRestrictionsRoute,
} from './legacyRestrictionsRedirect'
import { AmMessage } from 'amelia-booking-ui'
import { translate } from '../config/i18n'
import type { RouteRecordRaw } from 'vue-router'
import { createRouter, createWebHashHistory } from 'vue-router'
import {
  VIEW_CALENDAR_PAGE,
  VIEW_BOOKINGS_PAGE,
  WP_AMELIA_STAY_BOOKINGS_PAGE,
  WP_AMELIA_STAY_PRICING_PAGE,
  VIEW_PRICING_CALENDAR_PAGE,
  VIEW_DASHBOARD_PAGE,
  MANAGE_TAX_APPLICABILITY_PAGE,
  MANAGE_TAX_CALCULATION_PAGE,
  MANAGE_TAX_DETAILS_PAGE,
  MANAGE_TAX_PAGE,
  VIEW_FINANCE_PAGE,
  VIEW_PRICING_TAXES_PAGE,
  VIEW_FINANCE_TRANSACTIONS_PAGE,
  VIEW_GUESTS_PAGE,
  MANAGE_GUEST_DETAILS_PAGE,
  MANAGE_GUEST_PAGE,
  WP_AMELIA_STAY_CALENDAR_PAGE,
  WP_AMELIA_STAY_DASHBOARD_PAGE,
  WP_AMELIA_STAY_FINANCE_PAGE,
  WP_AMELIA_STAY_GUESTS_PAGE,
  WP_AMELIA_STAY_PROPERTY_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_AMENITIES_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_CONFIGURATION_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_PHOTOS_PAGE,
  VIEW_PROPERTY_ACCOMMODATIONS_PAGE,
  VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE,
  VIEW_PROPERTY_AMENITIES_PAGE,
  VIEW_PROPERTY_PAGE,
  VIEW_PROPERTY_GENERAL_PAGE,
} from '../constants/pages'
import GuestsPage from '../views/guests/GuestsPage.vue'
import GuestManagePage from '../views/guests/guest-manage/GuestManagePage.vue'
import GuestManageDetails from '../views/guests/guest-manage/sections/details/GuestManageDetails.vue'

const dashboardRoutes: RouteRecordRaw[] = [
  {
    path: '/',
    name: VIEW_DASHBOARD_PAGE,
    component: () => import('../views/dashboard/DashboardPage.vue'),
    beforeEnter: () => dashboardEntryRedirect(hasCurrentProperty()),
  },
  ...welcomeRoutes,
]

const calendarRoutes: RouteRecordRaw[] = [
  {
    path: '/',
    name: VIEW_CALENDAR_PAGE,
    component: () => import('../views/calendar/CalendarPage.vue'),
  },
]

const financePage = () => import('../views/finance/FinancePage.vue')
const financeRoutes: RouteRecordRaw[] = [
  {
    path: '/',
    name: VIEW_FINANCE_PAGE,
    redirect: { name: VIEW_FINANCE_TRANSACTIONS_PAGE },
  },
  {
    path: '/transactions',
    name: VIEW_FINANCE_TRANSACTIONS_PAGE,
    component: financePage,
  },
  {
    path: '/taxes/:pathMatch(.*)*',
    component: financePage,
  },
]

const guestsRoutes: RouteRecordRaw[] = [
  { path: '/', name: VIEW_GUESTS_PAGE, component: GuestsPage },
  {
    path: '/manage/:id(\\d+)?',
    name: MANAGE_GUEST_PAGE,
    component: GuestManagePage,
    redirect: { name: MANAGE_GUEST_DETAILS_PAGE },
    children: [
      {
        path: 'details',
        name: MANAGE_GUEST_DETAILS_PAGE,
        component: GuestManageDetails,
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    component: GuestsPage,
    beforeEnter: () => {
      AmMessage({ message: translate('guests.manage.messages.invalidLink'), type: 'error' })
      return { name: VIEW_GUESTS_PAGE, replace: true }
    },
  },
]

const propertyRoutes: RouteRecordRaw[] = [
  {
    path: '/',
    name: VIEW_PROPERTY_PAGE,
    redirect: { name: VIEW_PROPERTY_GENERAL_PAGE },
    component: () => import('../views/property/PropertyPage.vue'),
    children: [
      {
        path: 'general',
        name: VIEW_PROPERTY_GENERAL_PAGE,
        component: () => import('../views/property/PropertyPage.vue'),
      },
      {
        path: 'accommodation-types',
        name: VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE,
        component: () => import('../views/property/PropertyPage.vue'),
      },
      {
        path: 'accommodations',
        name: VIEW_PROPERTY_ACCOMMODATIONS_PAGE,
        component: () => import('../views/property/PropertyPage.vue'),
      },
      {
        path: 'amenities',
        name: VIEW_PROPERTY_AMENITIES_PAGE,
        component: () => import('../views/property/PropertyPage.vue'),
      },
    ],
  },
  {
    path: '/accommodation-types/manage/:id(\\d+)?',
    name: MANAGE_PROPERTY_ACCOMMODATION_TYPE_PAGE,
    component: () =>
      import('../views/property/accommodation-types/accommodation-type-manage/AccommodationTypeManagePage.vue'),
    redirect: { name: MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE },
    children: [
      {
        path: 'details',
        name: MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE,
        component: () =>
          import('../views/property/accommodation-types/accommodation-type-manage/sections/details/AccommodationTypeManageDetails.vue'),
      },
      {
        path: 'configuration',
        name: MANAGE_PROPERTY_ACCOMMODATION_TYPE_CONFIGURATION_PAGE,
        component: () =>
          import('../views/property/accommodation-types/accommodation-type-manage/sections/configuration/AccommodationTypeManageConfiguration.vue'),
      },
      {
        path: 'amenities',
        name: MANAGE_PROPERTY_ACCOMMODATION_TYPE_AMENITIES_PAGE,
        component: () =>
          import('../views/property/accommodation-types/accommodation-type-manage/sections/amenities/AccommodationTypeManageAmenities.vue'),
      },
      {
        path: 'photos',
        name: MANAGE_PROPERTY_ACCOMMODATION_TYPE_PHOTOS_PAGE,
        component: () =>
          import('../views/property/accommodation-types/accommodation-type-manage/sections/photos/AccommodationTypeManagePhotos.vue'),
      },
    ],
  },
]

const pricingRoutes: RouteRecordRaw[] = [
  {
    path: '/policies',
    name: 'booking-policies',
    component: () => import('../views/pricing/PricingPage.vue'),
  },
  {
    path: '/policies/new',
    name: 'booking-policy-create',
    component: () => import('../views/pricing/policies/BookingPolicyManagePage.vue'),
  },
  {
    path: '/policies/:id(\\d+)/edit',
    name: 'booking-policy-edit',
    component: () => import('../views/pricing/policies/BookingPolicyManagePage.vue'),
  },
  legacyRestrictionsRoute,
  {
    path: '/taxes',
    name: VIEW_PRICING_TAXES_PAGE,
    component: () => import('../views/pricing/PricingPage.vue'),
  },
  {
    path: '/taxes/manage/:id(\\d+)?',
    name: MANAGE_TAX_PAGE,
    component: () => import('../views/pricing/charge/charge-manage/ChargeManagePage.vue'),
    redirect: { name: MANAGE_TAX_DETAILS_PAGE },
    children: [
      {
        path: 'details',
        name: MANAGE_TAX_DETAILS_PAGE,
        component: () =>
          import('../views/pricing/charge/charge-manage/sections/ChargeManageDetails.vue'),
      },
      {
        path: 'calculation',
        name: MANAGE_TAX_CALCULATION_PAGE,
        component: () =>
          import('../views/pricing/charge/charge-manage/sections/ChargeManageCalculation.vue'),
      },
      {
        path: 'applicability',
        name: MANAGE_TAX_APPLICABILITY_PAGE,
        component: () =>
          import('../views/pricing/charge/charge-manage/sections/ChargeManageApplicability.vue'),
      },
    ],
  },

  {
    path: '/plans',
    name: 'rate-plans',
    component: () => import('../views/pricing/PricingPage.vue'),
  },
  {
    path: '/plans/new',
    name: 'rate-plan-create',
    component: () => import('../views/pricing/plans/RatePlanManagePage.vue'),
  },
  {
    path: '/plans/:id(\\d+)/edit',
    name: 'rate-plan-edit',
    component: () => import('../views/pricing/plans/RatePlanManagePage.vue'),
  },
  {
    path: '/',
    name: VIEW_PRICING_CALENDAR_PAGE,
    component: () => import('../views/pricing/PricingPage.vue'),
  },
]

const adminPageRoutes: Record<string, RouteRecordRaw[]> = {
  [WP_AMELIA_STAY_SETTINGS_PAGE]: settingsRoutes,
  [WP_AMELIA_STAY_BOOKINGS_PAGE]: [
    {
      path: '/',
      name: VIEW_BOOKINGS_PAGE,
      component: () => import('../views/bookings/BookingsPage.vue'),
    },
  ],
  [WP_AMELIA_STAY_DASHBOARD_PAGE]: dashboardRoutes,
  [WP_AMELIA_STAY_PRICING_PAGE]: pricingRoutes,
  [WP_AMELIA_STAY_CALENDAR_PAGE]: calendarRoutes,
  [WP_AMELIA_STAY_FINANCE_PAGE]: financeRoutes,
  [WP_AMELIA_STAY_GUESTS_PAGE]: guestsRoutes,
  [WP_AMELIA_STAY_PROPERTY_PAGE]: propertyRoutes,
}

const routes: RouteRecordRaw[] = withFallbackRoute(
  adminPageRoutes[window.ameliaStayAdmin?.currentAdminPage ?? ''] ?? guestsRoutes,
)

const router = createRouter({
  history: createWebHashHistory(),
  routes,
})

router.beforeEach((to) => {
  const setupUrl = setupFirstUrl(
    window.ameliaStayAdmin?.currentAdminPage,
    hasCurrentProperty(),
    window.location.href,
  )

  if (setupUrl) {
    window.location.replace(setupUrl)
    return false
  }

  const pricingUrl = getLegacyPricingUrl(window.location.href, to.fullPath)

  if (pricingUrl) {
    window.location.replace(pricingUrl)
    return false
  }

  if (window.ameliaStayAdmin?.currentAdminPage === WP_AMELIA_STAY_PRICING_PAGE) {
    return getLegacyRestrictionsRedirect(to) ?? true
  }

  return true
})

export default router
