import './editor.scss'
import {
  formatAccommodationTypeIdsCsv,
  normalizeAccommodationTypeIds,
  parseAccommodationTypeIdsCsv,
  type BookingTargetMode,
} from '../booking/options'
import {
  mountBookingElementorControls,
  parseElementorInt,
  type ElementorSettingsAdapter,
  type ElementorTargetSettings,
} from './panel'

const BOOKING_WIDGET_NAME = 'ameliastay_booking'
const ACCOMMODATION_WIDGET_NAME = 'ameliastay_accommodation'
const FORM_WIDGET_NAMES = new Set([BOOKING_WIDGET_NAME, ACCOMMODATION_WIDGET_NAME])
const BOOKING_CONTROLS_SELECTOR = '[data-amst-elementor-booking-controls]'
const ACCOMMODATION_CONTROLS_SELECTOR = '[data-amst-elementor-accommodation-controls]'

interface ElementorSettingsModel {
  get: (key: string) => unknown
  set: (attrs: Record<string, string>) => void
  on?: (event: string, callback: () => void) => void
  off?: (event: string, callback: () => void) => void
}

interface ElementorWidgetModel {
  get?: (key: string) => unknown
}

interface ElementorElementsCollection {
  models?: ElementorWidgetModel[]
}

interface ElementorContainer {
  model?: ElementorWidgetModel
  children?: ElementorContainer[]
}

interface ElementorWidgetView {
  getContainer?: () => unknown
}

interface ElementorHooksRegistry {
  addAction: (
    hook: string,
    callback: (panel: unknown, model: ElementorWidgetModel, view?: ElementorWidgetView) => void,
  ) => void
}

interface ElementorGlobal {
  hooks?: ElementorHooksRegistry
  documents?: {
    getCurrent?: () => { container?: ElementorContainer } | null
  }
  elements?: ElementorElementsCollection
}

interface ElementorCommandRunner {
  run: (command: string, args: { container: unknown; settings: Record<string, string> }) => void
}

interface ElementorWindow extends Window {
  elementor?: ElementorGlobal
  $e?: ElementorCommandRunner
  jQuery?: (target: Window) => { on: (event: string, handler: () => void) => void }
}

let activeModel: ElementorWidgetModel | null = null
let activeView: ElementorWidgetView | null = null
let activeMode: BookingTargetMode = 'booking'
let activeContainerEl: HTMLElement | null = null
let activeDispose: (() => void) | null = null
let panelObserver: MutationObserver | null = null
let hooksRegistered = false

const isSettingsModel = (value: unknown): value is ElementorSettingsModel =>
  typeof value === 'object' &&
  value !== null &&
  typeof (value as ElementorSettingsModel).get === 'function' &&
  typeof (value as ElementorSettingsModel).set === 'function'

const isFormWidgetModel = (model: ElementorWidgetModel | undefined): boolean => {
  if (model?.get?.('elType') !== 'widget') {
    return false
  }
  const widgetType = model.get('widgetType')
  return typeof widgetType === 'string' && FORM_WIDGET_NAMES.has(widgetType)
}

export const countFormWidgetsInDocument = (win: ElementorWindow): number => {
  let count = 0
  const visited = new Set<unknown>()

  const currentContainer = win.elementor?.documents?.getCurrent?.()?.container
  if (currentContainer) {
    const walkContainers = (node: ElementorContainer): void => {
      if (visited.has(node)) {
        return
      }
      visited.add(node)

      if (isFormWidgetModel(node.model)) {
        count += 1
      }

      if (Array.isArray(node.children)) {
        for (const child of node.children) {
          walkContainers(child)
        }
      }
    }

    walkContainers(currentContainer)
    return count
  }

  const walkModels = (models: ElementorWidgetModel[] | undefined): void => {
    if (!Array.isArray(models)) {
      return
    }
    for (const item of models) {
      if (visited.has(item)) {
        continue
      }
      visited.add(item)

      if (isFormWidgetModel(item)) {
        count += 1
      }

      const nested = item.get?.('elements') as ElementorElementsCollection | undefined
      walkModels(nested?.models)
    }
  }

  walkModels(win.elementor?.elements?.models)
  return count
}

const createAdapter = (
  model: ElementorWidgetModel,
  view: ElementorWidgetView | undefined,
  mode: BookingTargetMode,
): ElementorSettingsAdapter | null => {
  const settingsModel = model.get?.('settings')
  if (!isSettingsModel(settingsModel)) {
    return null
  }

  return {
    getSettings: (): ElementorTargetSettings => {
      const propertyId = parseElementorInt(settingsModel.get('property_id'))
      const rawType = settingsModel.get('accommodation_type_id')

      if (mode === 'accommodation') {
        return {
          propertyId,
          accommodationTypeId: parseElementorInt(rawType),
        }
      }

      const accommodationTypeIds = parseAccommodationTypeIdsCsv(rawType)
      return {
        propertyId,
        accommodationTypeId: accommodationTypeIds.length === 1 ? (accommodationTypeIds[0] ?? 0) : 0,
        accommodationTypeIds,
      }
    },
    setSettings: (next: ElementorTargetSettings) => {
      const serializedType =
        mode === 'accommodation'
          ? String(parseElementorInt(next.accommodationTypeId))
          : formatAccommodationTypeIdsCsv(
              normalizeAccommodationTypeIds(next.accommodationTypeIds, next.accommodationTypeId),
            )

      const payload = {
        property_id: String(next.propertyId),
        accommodation_type_id: serializedType,
      }
      const win = window as ElementorWindow
      const container = view?.getContainer?.()
      if (win.$e && container) {
        win.$e.run('document/elements/settings', {
          container,
          settings: payload,
        })
        return
      }
      settingsModel.set(payload)
    },
    subscribe: (listener: () => void) => {
      if (!settingsModel.on) {
        return () => {}
      }
      settingsModel.on('change:property_id change:accommodation_type_id', listener)
      return () => {
        settingsModel.off?.('change:property_id change:accommodation_type_id', listener)
      }
    },
    hasDuplicateWidget: () => countFormWidgetsInDocument(window as ElementorWindow) > 1,
  }
}

const cleanupActiveControls = (): void => {
  if (activeDispose) {
    activeDispose()
    activeDispose = null
  }
  activeContainerEl = null
}

const syncControlsMount = (): void => {
  const selector =
    activeMode === 'accommodation' ? ACCOMMODATION_CONTROLS_SELECTOR : BOOKING_CONTROLS_SELECTOR
  const target = document.querySelector<HTMLElement>(selector)
  if (!target) {
    cleanupActiveControls()
    return
  }

  if (target === activeContainerEl && activeDispose) {
    return
  }

  cleanupActiveControls()

  if (!activeModel) {
    return
  }

  const adapter = createAdapter(activeModel, activeView ?? undefined, activeMode)
  if (!adapter) {
    return
  }

  activeContainerEl = target
  activeDispose = mountBookingElementorControls(target, adapter, activeMode)
}

const ensurePanelObserver = (): void => {
  if (panelObserver || typeof MutationObserver === 'undefined') {
    return
  }

  const root = document.getElementById('elementor-panel') ?? document.body
  if (!root) {
    return
  }

  panelObserver = new MutationObserver(() => {
    syncControlsMount()
  })
  panelObserver.observe(root, { childList: true, subtree: true })
}

const openWidgetEditor = (
  mode: BookingTargetMode,
  model: ElementorWidgetModel,
  view?: ElementorWidgetView,
): void => {
  activeModel = model
  activeView = view ?? null
  activeMode = mode
  cleanupActiveControls()
  ensurePanelObserver()
  syncControlsMount()
}

const registerElementorHooks = (): void => {
  if (hooksRegistered) {
    return
  }

  const win = window as ElementorWindow
  if (!win.elementor?.hooks) {
    return
  }

  hooksRegistered = true
  win.elementor.hooks.addAction(
    `panel/open_editor/widget/${BOOKING_WIDGET_NAME}`,
    (_panel, model, view) => openWidgetEditor('booking', model, view),
  )
  win.elementor.hooks.addAction(
    `panel/open_editor/widget/${ACCOMMODATION_WIDGET_NAME}`,
    (_panel, model, view) => openWidgetEditor('accommodation', model, view),
  )
}

if (typeof window !== 'undefined') {
  const win = window as ElementorWindow
  registerElementorHooks()
  win.addEventListener('elementor/init', registerElementorHooks)
  win.jQuery?.(win).on('elementor:init', registerElementorHooks)
}
