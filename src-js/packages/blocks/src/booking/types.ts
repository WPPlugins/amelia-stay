export type BookingBlockAttributes = {
  propertyId: number
  accommodationTypeId: number
  accommodationTypeIds?: number[]
  ratePlanId: number
  anchor?: string
}

export type AccommodationBlockAttributes = {
  propertyId: number
  accommodationTypeId: number
  ratePlanId: number
  anchor?: string
}

export interface BookingBlockAccommodationTypeOption {
  id: number
  name: string
}

export interface BookingBlockPropertyOption {
  id: number
  name: string
  accommodation_types: BookingBlockAccommodationTypeOption[]
}

export interface BookingBlockOptionsData {
  default_property_id: number | null
  properties: BookingBlockPropertyOption[]
}

export interface BookingBlockLabels {
  blockTitle: string
  accommodationBlockTitle: string
  diviModuleTitle: string
  diviModulePluralTitle: string
  diviAccommodationModuleTitle: string
  diviAccommodationModulePluralTitle: string
  blockDescription: string
  accommodationBlockDescription: string
  settingsPanelTitle: string
  accommodationSettingsPanelTitle: string
  propertyLabel: string
  propertyHelp: string
  accommodationPropertyHelp: string
  defaultPropertyOption: string
  defaultPropertyNamedOption: string
  unavailablePropertyOption: string
  unavailablePropertyNotice: string
  accommodationTypeLabel: string
  accommodationTypesLabel: string
  accommodationTypeHelp: string
  accommodationTypesHelp: string
  singleAccommodationTypeHelp: string
  allAccommodationTypesOption: string
  selectAccommodationTypeOption: string
  selectAccommodationTypeNotice: string
  clearAccommodationTypesAction: string
  unavailableAccommodationTypeOption: string
  unavailableAccommodationTypeNotice: string
  noActivePropertyNotice: string
  noAccommodationTypesNotice: string
  openPropertiesLink: string
  loadingOptions: string
  loadingPreview: string
  loadingAccommodationPreview: string
  optionsError: string
  previewError: string
  accommodationPreviewError: string
  retryAction: string
  scopeDefaultProperty: string
  scopeUnconfigured: string
  duplicateWidgetNotice: string
}

export interface BookingBlockWindowConfig {
  restUrl: string
  previewUrl: string
  accommodationPreviewUrl: string
  nonce: string
  propertiesUrl: string
  labels: BookingBlockLabels
  keywords: string[]
}
