import type { PropertyGeneralDetails } from '@ameliastay/shared'
import { DEFAULT_PRICE_FORMAT } from '@ameliastay/shared'
import type { PriceSettings, WindowSettings } from '@admin/types'

const defaultWindowSettings: WindowSettings = {
  communicationLanguages: {
    default_language: 'en_US',
    languages: [{ code: 'en_US', label: '' }],
  },
  currentProperty: null,
  measurementSettings: {
    roomSizeUnit: 'sqm',
  },
  pageColumnSettings: {
    financeTaxesPage: [],
    financeTransactionsPage: [],
    guestsPage: [],
    ratePlansPage: [],
    bookingPoliciesPage: [],
    propertyAccommodationTypesPage: [],
    propertyAmenitiesPage: [],
    propertyAccommodationsPage: [],
  },
  priceSettings: { ...DEFAULT_PRICE_FORMAT },
  wordpress: {
    dateFormat: 'F j, Y',
    timeFormat: 'g:i a',
    startOfWeek: 1,
    timeZoneString: 'UTC',
    gmtOffset: 0,
    locale: 'en_US',
  },
}

const normalizeLocale = (locale: string): string =>
  locale === 'sr_RS' || locale === 'sr-RS' ? 'sr-Latn-RS' : locale

const getInitialWindowSettings = (): WindowSettings => {
  const localizedWindowSettings = window.ameliaStayAdmin?.windowSettings

  return {
    ...defaultWindowSettings,
    ...localizedWindowSettings,
    communicationLanguages: {
      ...defaultWindowSettings.communicationLanguages,
      ...localizedWindowSettings?.communicationLanguages,
      languages:
        localizedWindowSettings?.communicationLanguages?.languages ??
        defaultWindowSettings.communicationLanguages.languages,
    },
    currentProperty:
      localizedWindowSettings?.currentProperty ?? defaultWindowSettings.currentProperty,
    measurementSettings: {
      ...defaultWindowSettings.measurementSettings,
      ...localizedWindowSettings?.measurementSettings,
    },
    pageColumnSettings: {
      ...defaultWindowSettings.pageColumnSettings,
      ...localizedWindowSettings?.pageColumnSettings,
    },
    priceSettings: {
      ...defaultWindowSettings.priceSettings,
      ...localizedWindowSettings?.priceSettings,
    },
    wordpress: {
      ...defaultWindowSettings.wordpress,
      ...localizedWindowSettings?.wordpress,
      locale: normalizeLocale(
        localizedWindowSettings?.wordpress?.locale ?? defaultWindowSettings.wordpress.locale,
      ),
    },
  }
}

export const useWindowSettingsStore = defineStore('windowSettings', () => {
  const windowSettings = ref<WindowSettings>(getInitialWindowSettings())

  const setPageColumns = <Page extends keyof WindowSettings['pageColumnSettings']>(
    page: Page,
    columns: WindowSettings['pageColumnSettings'][Page],
  ) => {
    windowSettings.value.pageColumnSettings = {
      ...windowSettings.value.pageColumnSettings,
      [page]: columns,
    }
  }

  /** Apply a saved price format; every price on screen follows without a reload. */
  const setPriceSettings = (priceSettings: Partial<PriceSettings>) => {
    windowSettings.value.priceSettings = {
      ...windowSettings.value.priceSettings,
      ...priceSettings,
    }
  }

  /** Publish the saved Property response to consumers in this admin page. */
  const setCurrentProperty = (property: PropertyGeneralDetails) => {
    windowSettings.value.currentProperty = {
      id: property.id,
      name: property.name,
      baseCurrency: property.base_currency,
      timezone: property.timezone,
      checkInTime: property.check_in_time,
      checkOutTime: property.check_out_time,
    }
  }

  return {
    setPageColumns,
    setPriceSettings,
    setCurrentProperty,
    windowSettings,
  }
})
