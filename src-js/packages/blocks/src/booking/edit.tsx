import { InspectorControls, useBlockProps } from '@wordpress/block-editor'
import type { BlockEditProps } from '@wordpress/blocks'
import {
  Button,
  CheckboxControl,
  Disabled,
  ExternalLink,
  Notice,
  PanelBody,
  Placeholder,
  SelectControl,
  Spinner,
} from '@wordpress/components'
import { useCallback, useEffect, useMemo, useState } from '@wordpress/element'
import ServerSideRender from '@wordpress/server-side-render'
import { fetchBookingBlockOptions } from './api'
import { formatLabel, getBookingBlockConfig } from './config'
import { useHasDuplicateFormBlock } from './duplicate-guard'
import { bookingBlockIcon } from './icon'
import {
  applyPropertyChange,
  buildAccommodationTypeChecklistItems,
  buildPropertySelectOptions,
  buildScopeSummary,
  clearAccommodationTypeSelection,
  normalizeAccommodationTypeIds,
  resolveEffectiveProperty,
  toggleAccommodationTypeSelection,
} from './options'
import type { BookingBlockAttributes, BookingBlockOptionsData } from './types'

const PreviewLoading = () => {
  const { labels } = getBookingBlockConfig()

  return (
    <Placeholder icon={bookingBlockIcon} label={labels.blockTitle}>
      <div className="amst-booking-block__loading">
        <Spinner />
        <span>{labels.loadingPreview}</span>
      </div>
    </Placeholder>
  )
}

const PreviewError = () => {
  const { labels } = getBookingBlockConfig()

  return (
    <Placeholder icon={bookingBlockIcon} label={labels.blockTitle}>
      <Notice status="error" isDismissible={false}>
        {labels.previewError}
      </Notice>
    </Placeholder>
  )
}

export const BookingBlockEdit = ({
  attributes,
  setAttributes,
}: BlockEditProps<BookingBlockAttributes>) => {
  const propertyId = attributes.propertyId ?? 0
  const selectedTypeIds = useMemo(
    () =>
      normalizeAccommodationTypeIds(
        attributes.accommodationTypeIds,
        attributes.accommodationTypeId,
      ),
    [attributes.accommodationTypeIds, attributes.accommodationTypeId],
  )
  const ratePlanId = attributes.ratePlanId ?? 0

  const config = useMemo(() => getBookingBlockConfig(), [])
  const { labels, propertiesUrl } = config
  const hasDuplicateBlock = useHasDuplicateFormBlock()

  const [options, setOptions] = useState<BookingBlockOptionsData | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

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

  const effectiveProperty = useMemo(
    () => (options ? resolveEffectiveProperty(options, propertyId) : null),
    [options, propertyId],
  )

  const propertyOptions = useMemo(
    () => (options ? buildPropertySelectOptions(options, propertyId, labels) : []),
    [options, propertyId, labels],
  )

  const checklistItems = useMemo(
    () =>
      options
        ? buildAccommodationTypeChecklistItems(effectiveProperty, selectedTypeIds, labels)
        : [],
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

  const serverAttributes = useMemo(
    () => ({
      propertyId,
      accommodationTypeId: 0,
      accommodationTypeIds: selectedTypeIds,
      ratePlanId,
    }),
    [propertyId, selectedTypeIds, ratePlanId],
  )

  const blockProps = useBlockProps({
    className: 'amst-booking-block',
  })

  const handlePropertyChange = (nextValue: string) => {
    const parsed = Number.parseInt(nextValue, 10)
    setAttributes(applyPropertyChange(Number.isFinite(parsed) ? parsed : 0))
  }

  const handleToggleType = (typeId: number, checked: boolean) => {
    const defaultId = options?.default_property_id ?? null
    setAttributes(
      toggleAccommodationTypeSelection(propertyId, defaultId, selectedTypeIds, typeId, checked),
    )
  }

  const handleClearTypes = () => {
    setAttributes(clearAccommodationTypeSelection(propertyId))
  }

  const isTypeChecklistDisabled =
    loading || error !== null || scope.hasMissingProperty || !effectiveProperty

  return (
    <div {...blockProps}>
      <InspectorControls>
        <PanelBody title={labels.settingsPanelTitle} initialOpen={true}>
          {hasDuplicateBlock && (
            <div className="amst-booking-block__notice">
              <Notice status="warning" isDismissible={false}>
                {labels.duplicateWidgetNotice}
              </Notice>
            </div>
          )}

          {loading && (
            <div className="amst-booking-block__loading">
              <Spinner />
              <span>{labels.loadingOptions}</span>
            </div>
          )}

          {!loading && error && (
            <div className="amst-booking-block__notice">
              <Notice status="error" isDismissible={false}>
                <p>{error}</p>
                <Button variant="secondary" size="compact" onClick={() => loadOptions(true)}>
                  {labels.retryAction}
                </Button>
              </Notice>
            </div>
          )}

          {!loading && !error && scope.hasNoActiveProperties && (
            <div className="amst-booking-block__notice">
              <Notice status="warning" isDismissible={false}>
                <p>{labels.noActivePropertyNotice}</p>
                {propertiesUrl && (
                  <ExternalLink href={propertiesUrl}>{labels.openPropertiesLink}</ExternalLink>
                )}
              </Notice>
            </div>
          )}

          {!loading && !error && scope.hasMissingProperty && (
            <div className="amst-booking-block__notice">
              <Notice status="warning" isDismissible={false}>
                {formatLabel(labels.unavailablePropertyNotice, { id: propertyId })}
              </Notice>
            </div>
          )}

          {!loading &&
            !error &&
            scope.missingAccommodationTypeIds.map((missingId) => (
              <div key={missingId} className="amst-booking-block__notice">
                <Notice status="warning" isDismissible={false}>
                  {formatLabel(labels.unavailableAccommodationTypeNotice, {
                    id: missingId,
                  })}
                </Notice>
              </div>
            ))}

          {!loading && !error && scope.hasNoAccommodationTypes && (
            <div className="amst-booking-block__notice">
              <Notice status="warning" isDismissible={false}>
                {labels.noAccommodationTypesNotice}
              </Notice>
            </div>
          )}

          <div className="amst-booking-block__control">
            <SelectControl
              label={labels.propertyLabel}
              value={String(propertyId)}
              options={propertyOptions}
              help={labels.propertyHelp}
              disabled={loading || error !== null}
              onChange={handlePropertyChange}
              __nextHasNoMarginBottom={true}
              __next40pxDefaultSize={true}
            />
          </div>

          <div className="amst-booking-block__checklist-group">
            <div className="amst-booking-block__checklist-header">
              <span className="amst-booking-block__checklist-label">
                {labels.accommodationTypesLabel}
              </span>
              {selectedTypeIds.length > 0 && !isTypeChecklistDisabled && (
                <Button variant="link" size="small" onClick={handleClearTypes}>
                  {labels.clearAccommodationTypesAction}
                </Button>
              )}
            </div>

            {checklistItems.length > 0 && (
              <div
                className={
                  isTypeChecklistDisabled
                    ? 'amst-booking-block__checklist amst-booking-block__checklist--disabled'
                    : 'amst-booking-block__checklist'
                }
              >
                {checklistItems.map((item) => (
                  <CheckboxControl
                    key={item.id}
                    label={item.label}
                    checked={item.checked}
                    disabled={isTypeChecklistDisabled}
                    onChange={(checked) => handleToggleType(item.id, checked)}
                    __nextHasNoMarginBottom={true}
                  />
                ))}
              </div>
            )}

            <p className="amst-booking-block__checklist-help">{labels.accommodationTypesHelp}</p>
          </div>
        </PanelBody>
      </InspectorControls>

      <div className="amst-booking-block__bar">
        <span className="amst-booking-block__identity">
          {bookingBlockIcon}
          <span>{labels.blockTitle}</span>
        </span>
        <span className="amst-booking-block__scope">
          {`${scope.propertyText} · ${scope.accommodationTypeText}`}
        </span>
      </div>

      <div className="amst-booking-block__preview">
        <Disabled>
          <ServerSideRender
            block="ameliastay/booking"
            attributes={serverAttributes}
            skipBlockSupportAttributes={true}
            LoadingResponsePlaceholder={PreviewLoading}
            ErrorResponsePlaceholder={PreviewError}
          />
        </Disabled>
      </div>
    </div>
  )
}
