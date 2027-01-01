import './editor.scss'
import accommodationBaseMetadata from '../../../../src/Infrastructure/WP/Divi/Accommodation/module.json'
import bookingBaseMetadata from '../../../../src/Infrastructure/WP/Divi/Booking/module.json'
import { getBookingBlockConfig } from '../booking/config'
import { buildDiviAccommodationModuleMetadata, buildDiviModuleMetadata } from './attributes'
import { AccommodationDiviEdit, BookingDiviEdit } from './edit'
import { registerBookingDiviIcon } from './icon'
import { bookingDiviPlaceholderContent } from './placeholder'
import { AccommodationDiviSettingsContent, BookingDiviSettingsContent } from './settings'
import type { DiviModuleMetadata, DiviModuleRegistrationConfig, DiviWindow } from './types'

registerBookingDiviIcon()

const { labels } = getBookingBlockConfig()
const bookingMetadata = buildDiviModuleMetadata(bookingBaseMetadata as DiviModuleMetadata, labels)
const accommodationMetadata = buildDiviAccommodationModuleMetadata(
  accommodationBaseMetadata as DiviModuleMetadata,
  labels,
)

const diviBookingModule: DiviModuleRegistrationConfig = {
  metadata: bookingMetadata,
  renderers: {
    edit: BookingDiviEdit,
  },
  placeholderContent: bookingDiviPlaceholderContent,
  settings: {
    content: BookingDiviSettingsContent,
  },
}

const diviAccommodationModule: DiviModuleRegistrationConfig = {
  metadata: accommodationMetadata,
  renderers: {
    edit: AccommodationDiviEdit,
  },
  placeholderContent: bookingDiviPlaceholderContent,
  settings: {
    content: AccommodationDiviSettingsContent,
  },
}

const registerDiviModules = (): void => {
  if (typeof window === 'undefined') {
    return
  }

  const win = window as DiviWindow
  const hooks = win.vendor?.wp?.hooks
  const register = (): void => {
    win.divi?.moduleLibrary?.registerModule?.(diviBookingModule.metadata, diviBookingModule)
    win.divi?.moduleLibrary?.registerModule?.(
      diviAccommodationModule.metadata,
      diviAccommodationModule,
    )
  }

  if ((hooks?.didAction?.('divi.moduleLibrary.registerModuleLibraryStore.after') ?? 0) > 0) {
    register()
    return
  }

  if (typeof hooks?.addAction !== 'function') {
    return
  }

  hooks.addAction(
    'divi.moduleLibrary.registerModuleLibraryStore.after',
    'ameliastay.diviBookingModules',
    register,
  )
}

registerDiviModules()
