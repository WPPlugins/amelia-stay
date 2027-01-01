import { InspectorControls, useBlockProps } from '@wordpress/block-editor'
import type { BlockEditProps } from '@wordpress/blocks'
import {
  Button,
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
  applyAccommodationPropertyChange,
  applyAccommodationTypeChange,
  buildPropertySelectOptions,
  buildScopeSummary,
  buildSingleAccommodationTypeSelectOptions,
  resolveDefaultAccommodationSelection,
  resolveEffectiveProperty,
} from './options'
import type { AccommodationBlockAttributes, BookingBlockOptionsData } from './types'

const AccommodationPreviewLoading = () => {
  const { labels } = getBookingBlockConfig()

  return (
    <Placeholder icon={bookingBlockIcon} label={labels.accommodationBlockTitle}>
      <div className="amst-booking-block__loading">
        <Spinner />
        <span>{labels.loadingAccommodationPreview}</span>
      </div>
    </Placeholder>
  )
}

const AccommodationPreviewError = () => {
  const { labels } = getBookingBlockConfig()

  return (
    <Placeholder icon={bookingBlockIcon} label={labels.accommodationBlockTitle}>
      <Notice status="error" isDismissible={false}>
        {labels.accommodationPreviewError}
      </Notice>
    </Placeholder>
  )
}

export const AccommodationBlockEdit = ({
  attributes,
  setAttributes,
}: BlockEditProps<AccommodationBlockAttributes>) => {
  const propertyId = attributes.propertyId ?? 0
  const accommodationTypeId = attributes.accommodationTypeId ?? 0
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

  useEffect(() => {
    if (!options) {
      return
    }
    const defaults = resolveDefaultAccommodationSelection(options, propertyId, accommodationTypeId)
    if (defaults) {
      setAttributes(defaults)
    }
  }, [options, propertyId, accommodationTypeId, setAttributes])

  const effectiveProperty = useMemo(
    () => (options ? resolveEffectiveProperty(options, propertyId) : null),
    [options, propertyId],
  )

  const propertyOptions = useMemo(
    () => (options ? buildPropertySelectOptions(options, propertyId, labels) : []),
    [options, propertyId, labels],
  )

  const accommodationTypeOptions = useMemo(
    () =>
      options
        ? buildSingleAccommodationTypeSelectOptions(effectiveProperty, accommodationTypeId, labels)
        : [],
    [options, effectiveProperty, accommodationTypeId, labels],
  )

  const scope = useMemo(
    () => buildScopeSummary(options, { propertyId, accommodationTypeId }, labels, 'accommodation'),
    [options, propertyId, accommodationTypeId, labels],
  )

  const serverAttributes = useMemo(
    () => ({
      propertyId,
      accommodationTypeId,
      ratePlanId,
    }),
    [propertyId, accommodationTypeId, ratePlanId],
  )

  const blockProps = useBlockProps({
    className: 'amst-booking-block',
  })

  const handlePropertyChange = (nextValue: string) => {
    const parsed = Number.parseInt(nextValue, 10)
    const next = applyAccommodationPropertyChange(options, Number.isFinite(parsed) ? parsed : 0)
    setAttributes({
      propertyId: next.propertyId,
      accommodationTypeId: next.accommodationTypeId,
    })
  }

  const handleAccommodationTypeChange = (nextValue: string) => {
    const parsed = Number.parseInt(nextValue, 10)
    const defaultId = options?.default_property_id ?? null
    setAttributes(
      applyAccommodationTypeChange(propertyId, defaultId, Number.isFinite(parsed) ? parsed : 0),
    )
  }

  const isPropertyDisabled = loading || error !== null
  const isTypeDisabled = loading || error !== null || scope.hasMissingProperty || !effectiveProperty
  const showCanvasSetup =
    accommodationTypeId <= 0 && !scope.hasMissingProperty && !scope.hasNoActiveProperties

  return (
    <div {...blockProps}>
      <InspectorControls>
        <PanelBody title={labels.accommodationSettingsPanelTitle} initialOpen={true}>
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

          {!loading && !error && scope.hasMissingAccommodationType && (
            <div className="amst-booking-block__notice">
              <Notice status="warning" isDismissible={false}>
                {formatLabel(labels.unavailableAccommodationTypeNotice, {
                  id: accommodationTypeId,
                })}
              </Notice>
            </div>
          )}

          {!loading && !error && scope.hasNoAccommodationTypes && (
            <div className="amst-booking-block__notice">
              <Notice status="warning" isDismissible={false}>
                {labels.noAccommodationTypesNotice}
              </Notice>
            </div>
          )}

          {!loading && !error && scope.requiresAccommodationTypeSelection && (
            <div className="amst-booking-block__notice">
              <Notice status="warning" isDismissible={false}>
                {labels.selectAccommodationTypeNotice}
              </Notice>
            </div>
          )}

          <div className="amst-booking-block__control">
            <SelectControl
              label={labels.propertyLabel}
              value={String(propertyId)}
              options={propertyOptions}
              help={labels.accommodationPropertyHelp}
              disabled={isPropertyDisabled}
              onChange={handlePropertyChange}
              __nextHasNoMarginBottom={true}
              __next40pxDefaultSize={true}
            />
          </div>

          <SelectControl
            label={labels.accommodationTypeLabel}
            value={String(accommodationTypeId)}
            options={accommodationTypeOptions}
            help={labels.singleAccommodationTypeHelp}
            disabled={isTypeDisabled}
            onChange={handleAccommodationTypeChange}
            __nextHasNoMarginBottom={true}
            __next40pxDefaultSize={true}
          />
        </PanelBody>
      </InspectorControls>

      <div className="amst-booking-block__bar">
        <span className="amst-booking-block__identity">
          {bookingBlockIcon}
          <span>{labels.accommodationBlockTitle}</span>
        </span>
        <span className="amst-booking-block__scope">
          {`${scope.propertyText} · ${scope.accommodationTypeText}`}
        </span>
      </div>

      {showCanvasSetup ? (
        <div className="amst-booking-block__setup">
          <Placeholder
            icon={bookingBlockIcon}
            label={labels.accommodationBlockTitle}
            instructions={labels.selectAccommodationTypeNotice}
          >
            {loading ? (
              <div className="amst-booking-block__loading">
                <Spinner />
                <span>{labels.loadingOptions}</span>
              </div>
            ) : (
              <div className="amst-booking-block__setup-fields">
                <SelectControl
                  label={labels.propertyLabel}
                  value={String(propertyId)}
                  options={propertyOptions}
                  disabled={isPropertyDisabled}
                  onChange={handlePropertyChange}
                  __nextHasNoMarginBottom={true}
                  __next40pxDefaultSize={true}
                />
                <SelectControl
                  label={labels.accommodationTypeLabel}
                  value={String(accommodationTypeId)}
                  options={accommodationTypeOptions}
                  disabled={isTypeDisabled}
                  onChange={handleAccommodationTypeChange}
                  __nextHasNoMarginBottom={true}
                  __next40pxDefaultSize={true}
                />
              </div>
            )}
          </Placeholder>
        </div>
      ) : (
        <div className="amst-booking-block__preview">
          <Disabled>
            <ServerSideRender
              block="ameliastay/accommodation"
              attributes={serverAttributes}
              skipBlockSupportAttributes={true}
              LoadingResponsePlaceholder={AccommodationPreviewLoading}
              ErrorResponsePlaceholder={AccommodationPreviewError}
            />
          </Disabled>
        </div>
      )}
    </div>
  )
}
