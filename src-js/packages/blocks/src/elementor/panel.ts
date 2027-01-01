import { fetchBookingBlockOptions } from '../booking/api'
import { formatLabel, getBookingBlockConfig } from '../booking/config'
import {
  applyAccommodationPropertyChange,
  applyAccommodationTypeChange,
  applyPropertyChange,
  buildAccommodationTypeChecklistItems,
  buildPropertySelectOptions,
  buildScopeSummary,
  buildSingleAccommodationTypeSelectOptions,
  clearAccommodationTypeSelection,
  normalizeAccommodationTypeIds,
  parsePositiveInt,
  resolveDefaultAccommodationSelection,
  resolveEffectiveProperty,
  toggleAccommodationTypeSelection,
  type BookingTargetMode,
} from '../booking/options'
import type { BookingBlockOptionsData } from '../booking/types'

export interface ElementorTargetSettings {
  propertyId: number
  accommodationTypeId: number
  accommodationTypeIds?: number[]
}

export interface ElementorSettingsAdapter {
  getSettings: () => ElementorTargetSettings
  setSettings: (next: ElementorTargetSettings) => void
  subscribe: (listener: () => void) => () => void
  hasDuplicateWidget?: () => boolean
}

export const parseElementorInt = parsePositiveInt

export const mountBookingElementorControls = (
  containerEl: HTMLElement,
  adapter: ElementorSettingsAdapter,
  mode: BookingTargetMode = 'booking',
): (() => void) => {
  const { labels, propertiesUrl } = getBookingBlockConfig()

  let disposed = false
  let loading = true
  let error: string | null = null
  let options: BookingBlockOptionsData | null = null
  let requestId = 0

  const createNotice = (
    status: 'warning' | 'error',
    message: string,
    extraNodes: HTMLElement[] = [],
  ): HTMLDivElement => {
    const wrapper = document.createElement('div')
    wrapper.className = `amst-elementor-booking-controls__notice amst-elementor-booking-controls__notice--${status}`
    wrapper.setAttribute('role', status === 'error' ? 'alert' : 'status')

    const text = document.createElement('p')
    text.className = 'amst-elementor-booking-controls__notice-text'
    text.textContent = message
    wrapper.appendChild(text)

    for (const node of extraNodes) {
      wrapper.appendChild(node)
    }

    return wrapper
  }

  const createSelectField = (
    controlKey: 'property_id' | 'accommodation_type_id',
    labelText: string,
    helpText: string,
    selectedValue: number,
    selectOptions: readonly { label: string; value: string; disabled?: boolean }[],
    disabled: boolean,
    onChange: (nextValue: number) => void,
  ): HTMLDivElement => {
    const fieldId = `amst-elementor-${mode}-${controlKey}`
    const field = document.createElement('div')
    field.className = 'amst-elementor-booking-controls__field'

    const label = document.createElement('label')
    label.className = 'amst-elementor-booking-controls__label'
    label.htmlFor = fieldId
    label.textContent = labelText

    const select = document.createElement('select')
    select.id = fieldId
    select.className = 'amst-elementor-booking-controls__select'
    select.dataset.amstControl = controlKey
    select.disabled = disabled

    for (const option of selectOptions) {
      const optionEl = document.createElement('option')
      optionEl.value = option.value
      optionEl.textContent = option.label
      if (option.disabled) {
        optionEl.disabled = true
      }
      select.appendChild(optionEl)
    }

    select.value = String(selectedValue)
    select.addEventListener('change', () => {
      onChange(parseElementorInt(select.value))
    })

    const description = document.createElement('p')
    description.className = 'amst-elementor-booking-controls__help'
    description.textContent = helpText

    field.appendChild(label)
    field.appendChild(select)
    field.appendChild(description)

    return field
  }

  const createChecklistField = (
    selectedTypeIds: readonly number[],
    items: readonly { id: number; label: string; checked: boolean; unavailable: boolean }[],
    disabled: boolean,
    onToggle: (typeId: number, checked: boolean) => void,
    onClear: () => void,
  ): HTMLDivElement => {
    const field = document.createElement('div')
    field.className = 'amst-elementor-booking-controls__field'

    const header = document.createElement('div')
    header.className = 'amst-elementor-booking-controls__field-header'

    const label = document.createElement('span')
    label.className = 'amst-elementor-booking-controls__label'
    label.textContent = labels.accommodationTypesLabel
    header.appendChild(label)

    if (selectedTypeIds.length > 0 && !disabled) {
      const clearBtn = document.createElement('button')
      clearBtn.type = 'button'
      clearBtn.className = 'amst-elementor-booking-controls__clear'
      clearBtn.dataset.amstControl = 'clear_accommodation_types'
      clearBtn.textContent = labels.clearAccommodationTypesAction
      clearBtn.addEventListener('click', onClear)
      header.appendChild(clearBtn)
    }

    field.appendChild(header)

    if (items.length > 0) {
      const list = document.createElement('div')
      list.className = disabled
        ? 'amst-elementor-booking-controls__checklist amst-elementor-booking-controls__checklist--disabled'
        : 'amst-elementor-booking-controls__checklist'
      list.dataset.amstControl = 'accommodation_type_checklist'

      for (const item of items) {
        const optionRow = document.createElement('label')
        optionRow.className = 'amst-elementor-booking-controls__checkbox-row'

        const checkbox = document.createElement('input')
        checkbox.type = 'checkbox'
        checkbox.className = 'amst-elementor-booking-controls__checkbox'
        checkbox.dataset.amstControl = `accommodation_type_${item.id}`
        checkbox.value = String(item.id)
        checkbox.checked = item.checked
        checkbox.disabled = disabled
        checkbox.addEventListener('change', () => {
          onToggle(item.id, checkbox.checked)
        })

        const text = document.createElement('span')
        text.textContent = item.label

        optionRow.appendChild(checkbox)
        optionRow.appendChild(text)
        list.appendChild(optionRow)
      }

      field.appendChild(list)
    }

    const description = document.createElement('p')
    description.className = 'amst-elementor-booking-controls__help'
    description.textContent = labels.accommodationTypesHelp
    field.appendChild(description)

    return field
  }

  const render = (): void => {
    if (disposed) {
      return
    }

    const current = adapter.getSettings()
    const propertyId = parseElementorInt(current.propertyId)
    const accommodationTypeId = parseElementorInt(current.accommodationTypeId)
    const selectedTypeIds = normalizeAccommodationTypeIds(
      current.accommodationTypeIds,
      accommodationTypeId,
    )

    const effectiveProperty = options ? resolveEffectiveProperty(options, propertyId) : null
    const scope = buildScopeSummary(
      options,
      {
        propertyId,
        accommodationTypeId,
        accommodationTypeIds: selectedTypeIds,
      },
      labels,
      mode,
    )

    const propertyOptions = options
      ? buildPropertySelectOptions(options, propertyId, labels)
      : [
          {
            label: propertyId > 0 ? `#${propertyId}` : labels.defaultPropertyOption,
            value: String(propertyId),
          },
        ]

    const fragment = document.createDocumentFragment()

    if (adapter.hasDuplicateWidget?.()) {
      fragment.appendChild(createNotice('warning', labels.duplicateWidgetNotice))
    }

    if (loading) {
      const loadingRow = document.createElement('div')
      loadingRow.className = 'amst-elementor-booking-controls__loading'
      loadingRow.textContent = labels.loadingOptions
      fragment.appendChild(loadingRow)
    }

    if (!loading && error !== null) {
      const retryButton = document.createElement('button')
      retryButton.type = 'button'
      retryButton.className = 'amst-elementor-booking-controls__retry'
      retryButton.textContent = labels.retryAction
      retryButton.addEventListener('click', () => {
        loadOptions(true)
      })
      fragment.appendChild(createNotice('error', error, [retryButton]))
    }

    if (!loading && error === null && scope.hasNoActiveProperties) {
      const extra: HTMLElement[] = []
      if (propertiesUrl) {
        const link = document.createElement('a')
        link.className = 'amst-elementor-booking-controls__link'
        link.href = propertiesUrl
        link.target = '_blank'
        link.rel = 'noopener noreferrer'
        link.textContent = labels.openPropertiesLink
        extra.push(link)
      }
      fragment.appendChild(createNotice('warning', labels.noActivePropertyNotice, extra))
    }

    if (!loading && error === null && scope.hasMissingProperty) {
      fragment.appendChild(
        createNotice('warning', formatLabel(labels.unavailablePropertyNotice, { id: propertyId })),
      )
    }

    if (!loading && error === null && scope.missingAccommodationTypeIds.length > 0) {
      for (const missingId of scope.missingAccommodationTypeIds) {
        fragment.appendChild(
          createNotice(
            'warning',
            formatLabel(labels.unavailableAccommodationTypeNotice, { id: missingId }),
          ),
        )
      }
    }

    if (!loading && error === null && scope.hasNoAccommodationTypes) {
      fragment.appendChild(createNotice('warning', labels.noAccommodationTypesNotice))
    }

    if (!loading && error === null && scope.requiresAccommodationTypeSelection) {
      fragment.appendChild(createNotice('warning', labels.selectAccommodationTypeNotice))
    }

    const isPropertyDisabled = loading || error !== null
    const isTypeDisabled =
      loading || error !== null || scope.hasMissingProperty || effectiveProperty === null

    fragment.appendChild(
      createSelectField(
        'property_id',
        labels.propertyLabel,
        mode === 'accommodation' ? labels.accommodationPropertyHelp : labels.propertyHelp,
        propertyId,
        propertyOptions,
        isPropertyDisabled,
        (nextPropertyId) => {
          if (mode === 'accommodation') {
            adapter.setSettings(applyAccommodationPropertyChange(options, nextPropertyId))
            return
          }
          adapter.setSettings(applyPropertyChange(nextPropertyId))
        },
      ),
    )

    if (mode === 'accommodation') {
      const singleTypeOptions = options
        ? buildSingleAccommodationTypeSelectOptions(effectiveProperty, accommodationTypeId, labels)
        : [
            {
              label:
                accommodationTypeId > 0
                  ? `#${accommodationTypeId}`
                  : labels.selectAccommodationTypeOption,
              value: String(accommodationTypeId),
            },
          ]

      fragment.appendChild(
        createSelectField(
          'accommodation_type_id',
          labels.accommodationTypeLabel,
          labels.singleAccommodationTypeHelp,
          accommodationTypeId,
          singleTypeOptions,
          isTypeDisabled,
          (nextTypeId) => {
            adapter.setSettings(
              applyAccommodationTypeChange(
                propertyId,
                options?.default_property_id ?? null,
                nextTypeId,
              ),
            )
          },
        ),
      )
    } else {
      const checklistItems = options
        ? buildAccommodationTypeChecklistItems(effectiveProperty, selectedTypeIds, labels)
        : selectedTypeIds.map((id) => ({
            id,
            label: `#${id}`,
            checked: true,
            unavailable: false,
          }))

      fragment.appendChild(
        createChecklistField(
          selectedTypeIds,
          checklistItems,
          isTypeDisabled,
          (typeId, checked) => {
            const next = toggleAccommodationTypeSelection(
              propertyId,
              options?.default_property_id ?? null,
              selectedTypeIds,
              typeId,
              checked,
            )
            const nextIds = next.accommodationTypeIds ?? []
            adapter.setSettings({
              propertyId: next.propertyId,
              accommodationTypeId: nextIds.length === 1 ? (nextIds[0] ?? 0) : 0,
              accommodationTypeIds: nextIds,
            })
          },
          () => {
            const cleared = clearAccommodationTypeSelection(propertyId)
            adapter.setSettings({
              propertyId: cleared.propertyId,
              accommodationTypeId: 0,
              accommodationTypeIds: [],
            })
          },
        ),
      )
    }

    const activeEl = containerEl.ownerDocument.activeElement
    const focusedControl =
      activeEl instanceof HTMLElement && containerEl.contains(activeEl)
        ? (activeEl.dataset.amstControl ?? null)
        : null
    const focusedRetry =
      activeEl instanceof HTMLElement &&
      containerEl.contains(activeEl) &&
      activeEl.classList.contains('amst-elementor-booking-controls__retry')

    containerEl.replaceChildren(fragment)

    if (focusedControl) {
      const nextControl = containerEl.querySelector<
        HTMLSelectElement | HTMLInputElement | HTMLButtonElement
      >(`[data-amst-control="${focusedControl}"]`)
      if (nextControl && !nextControl.disabled) {
        nextControl.focus()
      }
    } else if (focusedRetry) {
      const nextRetry = containerEl.querySelector<HTMLButtonElement>(
        '.amst-elementor-booking-controls__retry',
      )
      if (nextRetry && !nextRetry.disabled) {
        nextRetry.focus()
      }
    }
  }

  const loadOptions = (forceRefresh = false): void => {
    const activeRequest = ++requestId
    loading = true
    error = null
    render()

    fetchBookingBlockOptions(forceRefresh)
      .then((data) => {
        if (disposed || activeRequest !== requestId) {
          return
        }
        options = data
        loading = false

        if (mode === 'accommodation') {
          const current = adapter.getSettings()
          const defaults = resolveDefaultAccommodationSelection(
            data,
            parseElementorInt(current.propertyId),
            parseElementorInt(current.accommodationTypeId),
          )
          if (defaults) {
            adapter.setSettings(defaults)
            render()
            return
          }
        }

        render()
      })
      .catch(() => {
        if (disposed || activeRequest !== requestId) {
          return
        }
        error = labels.optionsError
        loading = false
        render()
      })
  }

  const unsubscribe = adapter.subscribe(() => {
    render()
  })

  loadOptions()

  return () => {
    disposed = true
    unsubscribe()
    containerEl.replaceChildren()
  }
}
