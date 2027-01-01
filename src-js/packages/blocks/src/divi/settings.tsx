import { Fragment, useCallback, useEffect, useMemo, useRef, useState } from '@wordpress/element'
import { fetchBookingBlockOptions } from '../booking/api'
import { formatLabel, getBookingBlockConfig } from '../booking/config'
import {
  buildAccommodationTypeChecklistItems,
  buildPropertySelectOptions,
  buildScopeSummary,
  buildSingleAccommodationTypeSelectOptions,
  clearAccommodationTypeSelection,
  normalizeAccommodationTypeIds,
  resolveEffectiveProperty,
  toggleAccommodationTypeSelection,
  type AccommodationTypeChecklistItem,
} from '../booking/options'
import type { BookingBlockOptionsData } from '../booking/types'
import {
  extractDiviAccommodationAttributes,
  extractDiviBookingAttributes,
  normalizeDiviTypeCsv,
  stepDependentAttrSync,
  stepMultiDependentAttrSync,
  toDiviSelectOptions,
  type DependentAttrSyncState,
  type MultiDependentAttrSyncState,
} from './attributes'
import type { DiviSettingsContentProps, DiviWindow } from './types'

const getActiveModalOwner = (): string | undefined => {
  if (typeof window === 'undefined') {
    return undefined
  }
  return (window as DiviWindow).vendor?.wp?.data
    ?.select?.('divi/modal-library')
    ?.getModal?.('divi/module')?.owner
}

const dispatchModuleAttribute = (moduleId: string, attrName: string, value: unknown): void => {
  if (typeof window === 'undefined' || !moduleId) {
    return
  }

  const win = window as DiviWindow
  const editPostDispatch =
    win.vendor?.wp?.data?.dispatch?.('divi/edit-post') ??
    win.divi?.data?.dispatch?.('divi/edit-post')

  editPostDispatch?.editModuleAttribute?.({
    id: moduleId,
    attrName,
    value,
    subName: false,
  })
}

const DiviTypeChecklist = ({
  items,
  selectedCount,
  disabled,
  clearLabel,
  onToggle,
  onClear,
}: {
  items: readonly AccommodationTypeChecklistItem[]
  selectedCount: number
  disabled: boolean
  clearLabel: string
  onToggle: (typeId: number, checked: boolean) => void
  onClear: () => void
}) => (
  <div className="amst-divi-booking-settings__checklist-wrap">
    {selectedCount > 0 && !disabled && (
      <div className="amst-divi-booking-settings__checklist-actions">
        <button type="button" className="amst-divi-booking-settings__clear" onClick={onClear}>
          {clearLabel}
        </button>
      </div>
    )}

    {items.length > 0 && (
      <div
        className={
          disabled
            ? 'amst-divi-booking-settings__checklist amst-divi-booking-settings__checklist--disabled'
            : 'amst-divi-booking-settings__checklist'
        }
      >
        {items.map((item) => (
          <label key={item.id} className="amst-divi-booking-settings__checkbox-row">
            <input
              type="checkbox"
              checked={item.checked}
              disabled={disabled}
              onChange={(event: { target?: unknown }) =>
                onToggle(item.id, Boolean((event.target as HTMLInputElement | undefined)?.checked))
              }
            />
            <span>{item.label}</span>
          </label>
        ))}
      </div>
    )}
  </div>
)

export const BookingDiviSettingsContent = ({
  attrs,
  defaultSettingsAttrs,
  id,
  moduleId,
}: DiviSettingsContentProps) => {
  const { labels, propertiesUrl } = useMemo(() => getBookingBlockConfig(), [])
  const bookingAttrs = useMemo(() => extractDiviBookingAttributes(attrs), [attrs])
  const { propertyId } = bookingAttrs
  const selectedTypeIds = useMemo(
    () =>
      normalizeAccommodationTypeIds(
        bookingAttrs.accommodationTypeIds,
        bookingAttrs.accommodationTypeId,
      ),
    [bookingAttrs.accommodationTypeIds, bookingAttrs.accommodationTypeId],
  )
  const typeCsv = useMemo(() => normalizeDiviTypeCsv(selectedTypeIds), [selectedTypeIds])
  const activeModuleId = moduleId ?? id ?? getActiveModalOwner()

  const [options, setOptions] = useState<BookingBlockOptionsData | null>(null)
  const [loading, setLoading] = useState<boolean>(true)
  const [error, setError] = useState<string | null>(null)

  const syncStateRef = useRef<MultiDependentAttrSyncState>({
    ownerId: activeModuleId ?? null,
    previous: {
      propertyId,
      typeCsv,
    },
    pending: null,
  })

  const loadOptions = useCallback(
    (forceRefresh = false) => {
      let active = true
      setLoading(true)
      setError(null)

      fetchBookingBlockOptions(forceRefresh)
        .then((data) => {
          if (!active) {
            return
          }
          setOptions(data)
          setLoading(false)
        })
        .catch(() => {
          if (!active) {
            return
          }
          setError(labels.optionsError)
          setLoading(false)
        })

      return () => {
        active = false
      }
    },
    [labels.optionsError],
  )

  useEffect(() => loadOptions(false), [loadOptions])

  useEffect(() => {
    const { nextState, dispatch } = stepMultiDependentAttrSync(
      syncStateRef.current,
      { propertyId, typeCsv },
      options?.default_property_id ?? null,
      activeModuleId ?? null,
    )
    syncStateRef.current = nextState

    if (!activeModuleId || !dispatch) {
      return
    }

    if (typeof dispatch.typeCsv === 'string') {
      dispatchModuleAttribute(
        activeModuleId,
        'accommodationTypeId.innerContent.desktop.value',
        dispatch.typeCsv,
      )
    }

    if (typeof dispatch.propertyId === 'number') {
      dispatchModuleAttribute(
        activeModuleId,
        'propertyId.innerContent.desktop.value',
        String(dispatch.propertyId),
      )
    }
  }, [propertyId, typeCsv, options?.default_property_id, activeModuleId])

  const effectiveProperty = useMemo(
    () => (options ? resolveEffectiveProperty(options, propertyId) : null),
    [options, propertyId],
  )

  const propertyOptions = useMemo(
    () =>
      options
        ? buildPropertySelectOptions(options, propertyId, labels)
        : [
            {
              label: propertyId > 0 ? `#${propertyId}` : labels.defaultPropertyOption,
              value: String(propertyId),
            },
          ],
    [options, propertyId, labels],
  )

  const checklistItems = useMemo(
    () =>
      options
        ? buildAccommodationTypeChecklistItems(effectiveProperty, selectedTypeIds, labels)
        : selectedTypeIds.map((itemId) => ({
            id: itemId,
            label: `#${itemId}`,
            checked: true,
            unavailable: false,
          })),
    [options, effectiveProperty, selectedTypeIds, labels],
  )

  const scope = useMemo(
    () =>
      buildScopeSummary(
        options,
        { propertyId, accommodationTypeIds: selectedTypeIds },
        labels,
        'booking',
      ),
    [options, propertyId, selectedTypeIds, labels],
  )

  const handleToggleType = useCallback(
    (toggledId: number, checked: boolean) => {
      if (!activeModuleId) {
        return
      }
      const next = toggleAccommodationTypeSelection(
        propertyId,
        options?.default_property_id ?? null,
        selectedTypeIds,
        toggledId,
        checked,
      )
      const nextCsv = normalizeDiviTypeCsv(next.accommodationTypeIds ?? [])
      dispatchModuleAttribute(
        activeModuleId,
        'accommodationTypeId.innerContent.desktop.value',
        nextCsv,
      )
      if (next.propertyId !== propertyId) {
        dispatchModuleAttribute(
          activeModuleId,
          'propertyId.innerContent.desktop.value',
          String(next.propertyId),
        )
      }
    },
    [activeModuleId, propertyId, options?.default_property_id, selectedTypeIds],
  )

  const handleClearTypes = useCallback(() => {
    if (!activeModuleId) {
      return
    }
    clearAccommodationTypeSelection(propertyId)
    dispatchModuleAttribute(activeModuleId, 'accommodationTypeId.innerContent.desktop.value', '0')
  }, [activeModuleId, propertyId])

  const diviModule = (window as DiviWindow).divi?.module
  const diviFields = (window as DiviWindow).divi?.fieldLibrary
  if (!diviModule || !diviFields) {
    return null
  }

  const { GroupContainer, FieldContainer } = diviModule
  const { Select } = diviFields
  const isPropertyDisabled = loading || error !== null
  const isTypeDisabled = loading || error !== null || scope.hasMissingProperty || !effectiveProperty

  return (
    <Fragment>
      <GroupContainer id="mainContent" title={labels.settingsPanelTitle}>
        <div className="amst-divi-booking-settings">
          {loading && (
            <p className="amst-divi-booking-settings__loading">{labels.loadingOptions}</p>
          )}

          {!loading && error && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--error">
              <p>{error}</p>
              <button
                type="button"
                className="amst-divi-booking-settings__retry"
                onClick={() => loadOptions(true)}
              >
                {labels.retryAction}
              </button>
            </div>
          )}

          {!loading && !error && scope.hasNoActiveProperties && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning">
              <p>{labels.noActivePropertyNotice}</p>
              {propertiesUrl && (
                <a
                  className="amst-divi-booking-settings__link"
                  href={propertiesUrl}
                  target="_blank"
                  rel="noopener noreferrer"
                >
                  {labels.openPropertiesLink}
                </a>
              )}
            </div>
          )}

          {!loading && !error && scope.hasMissingProperty && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning">
              <p>{formatLabel(labels.unavailablePropertyNotice, { id: propertyId })}</p>
            </div>
          )}

          {!loading &&
            !error &&
            scope.missingAccommodationTypeIds.map((missingId) => (
              <div
                key={missingId}
                className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning"
              >
                <p>
                  {formatLabel(labels.unavailableAccommodationTypeNotice, {
                    id: missingId,
                  })}
                </p>
              </div>
            ))}

          {!loading && !error && scope.hasNoAccommodationTypes && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning">
              <p>{labels.noAccommodationTypesNotice}</p>
            </div>
          )}

          <div
            className={
              isPropertyDisabled
                ? 'amst-divi-booking-settings__field amst-divi-booking-settings__field--disabled'
                : 'amst-divi-booking-settings__field'
            }
          >
            <FieldContainer
              attrName="propertyId.innerContent"
              label={labels.propertyLabel}
              description={labels.propertyHelp}
              defaultAttr={defaultSettingsAttrs?.propertyId?.innerContent}
            >
              <Select
                name="propertyId.innerContent"
                options={toDiviSelectOptions(propertyOptions)}
                disabled={isPropertyDisabled}
              />
            </FieldContainer>
          </div>

          <div
            className={
              isTypeDisabled
                ? 'amst-divi-booking-settings__field amst-divi-booking-settings__field--disabled'
                : 'amst-divi-booking-settings__field'
            }
          >
            <FieldContainer
              attrName="accommodationTypeId.innerContent"
              label={labels.accommodationTypesLabel}
              description={labels.accommodationTypesHelp}
              defaultAttr={defaultSettingsAttrs?.accommodationTypeId?.innerContent}
            >
              <DiviTypeChecklist
                items={checklistItems}
                selectedCount={selectedTypeIds.length}
                disabled={isTypeDisabled}
                clearLabel={labels.clearAccommodationTypesAction}
                onToggle={handleToggleType}
                onClear={handleClearTypes}
              />
            </FieldContainer>
          </div>
        </div>
      </GroupContainer>
    </Fragment>
  )
}

export const AccommodationDiviSettingsContent = ({
  attrs,
  defaultSettingsAttrs,
  id,
  moduleId,
}: DiviSettingsContentProps) => {
  const { labels, propertiesUrl } = useMemo(() => getBookingBlockConfig(), [])
  const accommodationAttrs = useMemo(() => extractDiviAccommodationAttributes(attrs), [attrs])
  const { propertyId, accommodationTypeId } = accommodationAttrs
  const activeModuleId = moduleId ?? id ?? getActiveModalOwner()

  const [options, setOptions] = useState<BookingBlockOptionsData | null>(null)
  const [loading, setLoading] = useState<boolean>(true)
  const [error, setError] = useState<string | null>(null)

  const syncStateRef = useRef<DependentAttrSyncState>({
    ownerId: activeModuleId ?? null,
    previous: {
      propertyId,
      accommodationTypeId,
    },
    pending: null,
  })

  const loadOptions = useCallback(
    (forceRefresh = false) => {
      let active = true
      setLoading(true)
      setError(null)

      fetchBookingBlockOptions(forceRefresh)
        .then((data) => {
          if (!active) {
            return
          }
          setOptions(data)
          setLoading(false)
        })
        .catch(() => {
          if (!active) {
            return
          }
          setError(labels.optionsError)
          setLoading(false)
        })

      return () => {
        active = false
      }
    },
    [labels.optionsError],
  )

  useEffect(() => loadOptions(false), [loadOptions])

  useEffect(() => {
    const { nextState, dispatch } = stepDependentAttrSync(
      syncStateRef.current,
      { propertyId, accommodationTypeId },
      options,
      activeModuleId ?? null,
    )
    syncStateRef.current = nextState

    if (!activeModuleId || !dispatch) {
      return
    }

    if (typeof dispatch.accommodationTypeId === 'number') {
      dispatchModuleAttribute(
        activeModuleId,
        'accommodationTypeId.innerContent.desktop.value',
        String(dispatch.accommodationTypeId),
      )
    }

    if (typeof dispatch.propertyId === 'number') {
      dispatchModuleAttribute(
        activeModuleId,
        'propertyId.innerContent.desktop.value',
        String(dispatch.propertyId),
      )
    }
  }, [propertyId, accommodationTypeId, options, activeModuleId])

  const effectiveProperty = useMemo(
    () => (options ? resolveEffectiveProperty(options, propertyId) : null),
    [options, propertyId],
  )

  const propertyOptions = useMemo(
    () =>
      options
        ? buildPropertySelectOptions(options, propertyId, labels)
        : [
            {
              label: propertyId > 0 ? `#${propertyId}` : labels.defaultPropertyOption,
              value: String(propertyId),
            },
          ],
    [options, propertyId, labels],
  )

  const accommodationTypeOptions = useMemo(
    () =>
      options
        ? buildSingleAccommodationTypeSelectOptions(effectiveProperty, accommodationTypeId, labels)
        : [
            {
              label:
                accommodationTypeId > 0
                  ? `#${accommodationTypeId}`
                  : labels.selectAccommodationTypeOption,
              value: String(accommodationTypeId),
            },
          ],
    [options, effectiveProperty, accommodationTypeId, labels],
  )

  const scope = useMemo(
    () => buildScopeSummary(options, { propertyId, accommodationTypeId }, labels, 'accommodation'),
    [options, propertyId, accommodationTypeId, labels],
  )

  const diviModule = (window as DiviWindow).divi?.module
  const diviFields = (window as DiviWindow).divi?.fieldLibrary
  if (!diviModule || !diviFields) {
    return null
  }

  const { GroupContainer, FieldContainer } = diviModule
  const { Select } = diviFields
  const isPropertyDisabled = loading || error !== null
  const isTypeDisabled = loading || error !== null || scope.hasMissingProperty || !effectiveProperty

  return (
    <Fragment>
      <GroupContainer id="mainContent" title={labels.accommodationSettingsPanelTitle}>
        <div className="amst-divi-booking-settings">
          {loading && (
            <p className="amst-divi-booking-settings__loading">{labels.loadingOptions}</p>
          )}

          {!loading && error && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--error">
              <p>{error}</p>
              <button
                type="button"
                className="amst-divi-booking-settings__retry"
                onClick={() => loadOptions(true)}
              >
                {labels.retryAction}
              </button>
            </div>
          )}

          {!loading && !error && scope.hasNoActiveProperties && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning">
              <p>{labels.noActivePropertyNotice}</p>
              {propertiesUrl && (
                <a
                  className="amst-divi-booking-settings__link"
                  href={propertiesUrl}
                  target="_blank"
                  rel="noopener noreferrer"
                >
                  {labels.openPropertiesLink}
                </a>
              )}
            </div>
          )}

          {!loading && !error && scope.hasMissingProperty && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning">
              <p>{formatLabel(labels.unavailablePropertyNotice, { id: propertyId })}</p>
            </div>
          )}

          {!loading && !error && scope.hasMissingAccommodationType && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning">
              <p>
                {formatLabel(labels.unavailableAccommodationTypeNotice, {
                  id: accommodationTypeId,
                })}
              </p>
            </div>
          )}

          {!loading && !error && scope.hasNoAccommodationTypes && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning">
              <p>{labels.noAccommodationTypesNotice}</p>
            </div>
          )}

          {!loading && !error && scope.requiresAccommodationTypeSelection && (
            <div className="amst-divi-booking-settings__notice amst-divi-booking-settings__notice--warning">
              <p>{labels.selectAccommodationTypeNotice}</p>
            </div>
          )}

          <div
            className={
              isPropertyDisabled
                ? 'amst-divi-booking-settings__field amst-divi-booking-settings__field--disabled'
                : 'amst-divi-booking-settings__field'
            }
          >
            <FieldContainer
              attrName="propertyId.innerContent"
              label={labels.propertyLabel}
              description={labels.accommodationPropertyHelp}
              defaultAttr={defaultSettingsAttrs?.propertyId?.innerContent}
            >
              <Select
                name="propertyId.innerContent"
                options={toDiviSelectOptions(propertyOptions)}
                disabled={isPropertyDisabled}
              />
            </FieldContainer>
          </div>

          <div
            className={
              isTypeDisabled
                ? 'amst-divi-booking-settings__field amst-divi-booking-settings__field--disabled'
                : 'amst-divi-booking-settings__field'
            }
          >
            <FieldContainer
              attrName="accommodationTypeId.innerContent"
              label={labels.accommodationTypeLabel}
              description={labels.singleAccommodationTypeHelp}
              defaultAttr={defaultSettingsAttrs?.accommodationTypeId?.innerContent}
            >
              <Select
                name="accommodationTypeId.innerContent"
                options={toDiviSelectOptions(accommodationTypeOptions)}
                disabled={isTypeDisabled}
              />
            </FieldContainer>
          </div>
        </div>
      </GroupContainer>
    </Fragment>
  )
}
