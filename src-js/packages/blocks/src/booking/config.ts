import type { BookingBlockLabels, BookingBlockWindowConfig } from './types'

export const DEFAULT_BOOKING_BLOCK_LABELS: BookingBlockLabels = {
  blockTitle: 'Booking Form',
  accommodationBlockTitle: 'Accommodation Page',
  diviModuleTitle: 'Amelia Stay Booking Form',
  diviModulePluralTitle: 'Amelia Stay Booking Forms',
  diviAccommodationModuleTitle: 'Amelia Stay Accommodation Page',
  diviAccommodationModulePluralTitle: 'Amelia Stay Accommodation Pages',
  blockDescription: 'Display the Amelia Stay booking form for a property or accommodation type.',
  accommodationBlockDescription:
    'Display the Amelia Stay accommodation page with gallery, calendar, and booking box for one accommodation type.',
  settingsPanelTitle: 'Booking target',
  accommodationSettingsPanelTitle: 'Accommodation target',
  propertyLabel: 'Property',
  propertyHelp: 'Choose which property this form books, or use the default active property.',
  accommodationPropertyHelp:
    'Choose which property this accommodation belongs to, or use the default active property.',
  defaultPropertyOption: 'Automatic (default active property)',
  defaultPropertyNamedOption: 'Automatic ({name})',
  unavailablePropertyOption: 'Property #{id} (unavailable)',
  unavailablePropertyNotice:
    'The selected property (#{id}) is inactive or no longer exists. Choose an active property.',
  accommodationTypeLabel: 'Accommodation type',
  accommodationTypesLabel: 'Accommodation types',
  accommodationTypeHelp:
    'Show all accommodation types for the property, or lock the form to a single accommodation type.',
  accommodationTypesHelp:
    'Leave all unchecked to include all accommodation types, or select specific types to filter the form.',
  singleAccommodationTypeHelp: 'Choose the accommodation type displayed on this page.',
  allAccommodationTypesOption: 'All accommodation types',
  selectAccommodationTypeOption: 'Select an accommodation type…',
  selectAccommodationTypeNotice: 'Select an accommodation type to display its page.',
  clearAccommodationTypesAction: 'Show all types',
  unavailableAccommodationTypeOption: 'Accommodation type #{id} (unavailable)',
  unavailableAccommodationTypeNotice:
    'The selected accommodation type (#{id}) is inactive, deleted, or belongs to another property.',
  noActivePropertyNotice:
    'No active property found. Activate a property in Amelia Stay before publishing this form.',
  noAccommodationTypesNotice: 'This property has no active accommodation types yet.',
  openPropertiesLink: 'Open Property settings',
  loadingOptions: 'Loading properties and accommodation types…',
  loadingPreview: 'Loading booking form preview…',
  loadingAccommodationPreview: 'Loading accommodation page preview…',
  optionsError: 'Could not load properties and accommodation types.',
  previewError: 'Could not load the booking form preview.',
  accommodationPreviewError: 'Could not load the accommodation page preview.',
  retryAction: 'Try again',
  scopeDefaultProperty: '{name} (default)',
  scopeUnconfigured: 'No active property',
  duplicateWidgetNotice:
    'Only one booking form is shown per page. Remove the extra Booking Form widget so visitors see the intended form.',
}

const DEFAULT_KEYWORDS: string[] = [
  'booking',
  'hotel',
  'reservation',
  'room',
  'accommodation',
  'amelia',
]

interface BookingBlockWindow {
  ameliaStayBookingBlock?: Partial<BookingBlockWindowConfig>
}

export const getBookingBlockConfig = (): BookingBlockWindowConfig => {
  const globalConfig =
    typeof window !== 'undefined'
      ? (window as Window & BookingBlockWindow).ameliaStayBookingBlock
      : undefined

  return {
    restUrl: globalConfig?.restUrl ?? '',
    previewUrl: globalConfig?.previewUrl ?? '',
    accommodationPreviewUrl: globalConfig?.accommodationPreviewUrl ?? '',
    nonce: globalConfig?.nonce ?? '',
    propertiesUrl: globalConfig?.propertiesUrl ?? '',
    labels: {
      ...DEFAULT_BOOKING_BLOCK_LABELS,
      ...globalConfig?.labels,
    },
    keywords: Array.isArray(globalConfig?.keywords) ? globalConfig.keywords : DEFAULT_KEYWORDS,
  }
}

export const formatLabel = (template: string, params: Record<string, string | number>): string => {
  let formatted = template
  for (const [key, value] of Object.entries(params)) {
    formatted = formatted.replaceAll(`{${key}}`, () => String(value))
  }
  return formatted
}
