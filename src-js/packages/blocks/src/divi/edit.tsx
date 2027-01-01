import { useCallback, useEffect, useMemo, useState } from '@wordpress/element'
import { fetchBookingBlockOptions } from '../booking/api'
import { getBookingBlockConfig } from '../booking/config'
import {
  buildScopeSummary,
  normalizeAccommodationTypeIds,
  resolveDefaultAccommodationSelection,
} from '../booking/options'
import type { BookingBlockOptionsData } from '../booking/types'
import { extractDiviAccommodationAttributes, extractDiviBookingAttributes } from './attributes'
import { diviBookingBarIcon } from './icon'
import { fetchAccommodationPreviewHtml, fetchBookingPreviewHtml } from './preview-api'
import { bookingDiviClassnames, BookingDiviModuleStyles, BookingDiviScriptData } from './styles'
import type { DiviEditProps, DiviWindow } from './types'

export const BookingDiviEdit = ({ attrs, id, name, elements }: DiviEditProps) => {
  const { labels } = useMemo(() => getBookingBlockConfig(), [])
  const bookingAttrs = useMemo(() => extractDiviBookingAttributes(attrs), [attrs])
  const { propertyId, ratePlanId } = bookingAttrs
  const selectedTypeIds = useMemo(
    () =>
      normalizeAccommodationTypeIds(
        bookingAttrs.accommodationTypeIds,
        bookingAttrs.accommodationTypeId,
      ),
    [bookingAttrs.accommodationTypeIds, bookingAttrs.accommodationTypeId],
  )
  const selectedTypeKey = useMemo(() => selectedTypeIds.join(','), [selectedTypeIds])

  const [options, setOptions] = useState<BookingBlockOptionsData | null>(null)
  const [previewHtml, setPreviewHtml] = useState<string>('')
  const [previewLoading, setPreviewLoading] = useState<boolean>(true)
  const [previewError, setPreviewError] = useState<string | null>(null)
  const [reloadToken, setReloadToken] = useState<number>(0)

  useEffect(() => {
    let active = true
    fetchBookingBlockOptions(false)
      .then((data) => {
        if (active) {
          setOptions(data)
        }
      })
      .catch(() => {
        // Scope summary degrades gracefully to raw IDs/default labels when options fail.
      })

    return () => {
      active = false
    }
  }, [])

  useEffect(() => {
    const controller = new AbortController()
    setPreviewLoading(true)
    setPreviewError(null)

    const typeIds = selectedTypeKey ? selectedTypeKey.split(',').map((part) => Number(part)) : []

    fetchBookingPreviewHtml(
      {
        propertyId,
        accommodationTypeId: 0,
        accommodationTypeIds: typeIds,
        ratePlanId,
      },
      controller.signal,
    )
      .then((html) => {
        if (controller.signal.aborted) {
          return
        }
        setPreviewHtml(html)
        setPreviewLoading(false)
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted || (error instanceof Error && error.name === 'AbortError')) {
          return
        }
        setPreviewError(labels.previewError)
        setPreviewLoading(false)
      })

    return () => {
      controller.abort()
    }
  }, [propertyId, selectedTypeKey, ratePlanId, reloadToken, labels.previewError])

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

  const handleRetryPreview = useCallback(() => {
    setReloadToken((count) => count + 1)
  }, [])

  const ModuleContainer = (window as DiviWindow).divi?.module?.ModuleContainer
  if (!ModuleContainer) {
    return null
  }

  return (
    <ModuleContainer
      attrs={attrs}
      elements={elements}
      id={id}
      moduleClassName="amst_divi_booking"
      name={name}
      scriptDataComponent={BookingDiviScriptData}
      stylesComponent={BookingDiviModuleStyles}
      classnamesFunction={bookingDiviClassnames}
    >
      {elements?.styleComponents?.({
        attrName: 'module',
      })}

      <div className="et_pb_module_inner amst-divi-booking">
        <div className="amst-divi-booking__bar">
          <span className="amst-divi-booking__identity">
            {diviBookingBarIcon}
            <span>{labels.blockTitle}</span>
          </span>
          <span className="amst-divi-booking__scope">
            {`${scope.propertyText} · ${scope.accommodationTypeText}`}
          </span>
        </div>

        {previewLoading && (
          <div className="amst-divi-booking__state">
            <span>{labels.loadingPreview}</span>
          </div>
        )}

        {!previewLoading && previewError && (
          <div className="amst-divi-booking__state amst-divi-booking__state--error">
            <p>{previewError}</p>
            <button type="button" className="amst-divi-booking__retry" onClick={handleRetryPreview}>
              {labels.retryAction}
            </button>
          </div>
        )}

        {!previewLoading && !previewError && (
          <div
            className="amst-divi-booking__preview"
            inert={true}
            dangerouslySetInnerHTML={{ __html: previewHtml }}
          />
        )}
      </div>
    </ModuleContainer>
  )
}

const dispatchCanvasModuleAttribute = (moduleId: string, attrName: string, value: string): void => {
  if (typeof window === 'undefined' || !moduleId) {
    return
  }

  const candidates: DiviWindow[] = [window as DiviWindow]
  try {
    if (window.parent && window.parent !== window) {
      candidates.push(window.parent as DiviWindow)
    }
  } catch {
    // Ignore cross-origin parent access errors.
  }

  for (const win of candidates) {
    const editPostDispatch =
      win.vendor?.wp?.data?.dispatch?.('divi/edit-post') ??
      win.divi?.data?.dispatch?.('divi/edit-post')
    if (editPostDispatch?.editModuleAttribute) {
      editPostDispatch.editModuleAttribute({
        id: moduleId,
        attrName,
        value,
        subName: false,
      })
      return
    }
  }
}

export const AccommodationDiviEdit = ({ attrs, id, name, elements }: DiviEditProps) => {
  const { labels } = useMemo(() => getBookingBlockConfig(), [])
  const accommodationAttrs = useMemo(() => extractDiviAccommodationAttributes(attrs), [attrs])
  const { propertyId, accommodationTypeId, ratePlanId } = accommodationAttrs

  const [options, setOptions] = useState<BookingBlockOptionsData | null>(null)
  const [previewHtml, setPreviewHtml] = useState<string>('')
  const [previewLoading, setPreviewLoading] = useState<boolean>(false)
  const [previewError, setPreviewError] = useState<string | null>(null)
  const [reloadToken, setReloadToken] = useState<number>(0)

  useEffect(() => {
    let active = true
    fetchBookingBlockOptions(false)
      .then((data) => {
        if (active) {
          setOptions(data)
        }
      })
      .catch(() => {
        // Scope summary degrades gracefully to raw IDs/default labels when options fail.
      })

    return () => {
      active = false
    }
  }, [])

  const defaultSelection = useMemo(
    () =>
      options
        ? resolveDefaultAccommodationSelection(options, propertyId, accommodationTypeId)
        : null,
    [options, propertyId, accommodationTypeId],
  )

  useEffect(() => {
    if (!id || !defaultSelection) {
      return
    }
    dispatchCanvasModuleAttribute(
      id,
      'accommodationTypeId.innerContent.desktop.value',
      String(defaultSelection.accommodationTypeId),
    )
    if (defaultSelection.propertyId !== propertyId) {
      dispatchCanvasModuleAttribute(
        id,
        'propertyId.innerContent.desktop.value',
        String(defaultSelection.propertyId),
      )
    }
  }, [id, defaultSelection, propertyId])

  const effectivePropertyId = defaultSelection?.propertyId ?? propertyId
  const effectiveTypeId = defaultSelection?.accommodationTypeId ?? accommodationTypeId

  const scope = useMemo(
    () =>
      buildScopeSummary(
        options,
        { propertyId: effectivePropertyId, accommodationTypeId: effectiveTypeId },
        labels,
        'accommodation',
      ),
    [options, effectivePropertyId, effectiveTypeId, labels],
  )

  const needsTypeSelection =
    effectiveTypeId <= 0 && !scope.hasMissingProperty && !scope.hasNoActiveProperties

  useEffect(() => {
    if (needsTypeSelection) {
      setPreviewLoading(false)
      setPreviewError(null)
      setPreviewHtml('')
      return
    }

    const controller = new AbortController()
    setPreviewLoading(true)
    setPreviewError(null)

    fetchAccommodationPreviewHtml(
      {
        propertyId: effectivePropertyId,
        accommodationTypeId: effectiveTypeId,
        ratePlanId,
      },
      controller.signal,
    )
      .then((html) => {
        if (controller.signal.aborted) {
          return
        }
        setPreviewHtml(html)
        setPreviewLoading(false)
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted || (error instanceof Error && error.name === 'AbortError')) {
          return
        }
        setPreviewError(labels.accommodationPreviewError)
        setPreviewLoading(false)
      })

    return () => {
      controller.abort()
    }
  }, [
    needsTypeSelection,
    effectivePropertyId,
    effectiveTypeId,
    ratePlanId,
    reloadToken,
    labels.accommodationPreviewError,
  ])

  const handleRetryPreview = useCallback(() => {
    setReloadToken((count) => count + 1)
  }, [])

  const ModuleContainer = (window as DiviWindow).divi?.module?.ModuleContainer
  if (!ModuleContainer) {
    return null
  }

  return (
    <ModuleContainer
      attrs={attrs}
      elements={elements}
      id={id}
      moduleClassName="amst_divi_accommodation"
      name={name}
      scriptDataComponent={BookingDiviScriptData}
      stylesComponent={BookingDiviModuleStyles}
      classnamesFunction={bookingDiviClassnames}
    >
      {elements?.styleComponents?.({
        attrName: 'module',
      })}

      <div className="et_pb_module_inner amst-divi-booking">
        <div className="amst-divi-booking__bar">
          <span className="amst-divi-booking__identity">
            {diviBookingBarIcon}
            <span>{labels.accommodationBlockTitle}</span>
          </span>
          <span className="amst-divi-booking__scope">
            {`${scope.propertyText} · ${scope.accommodationTypeText}`}
          </span>
        </div>

        {needsTypeSelection && (
          <div className="amst-divi-booking__state">
            <span>{labels.selectAccommodationTypeNotice}</span>
          </div>
        )}

        {!needsTypeSelection && previewLoading && (
          <div className="amst-divi-booking__state">
            <span>{labels.loadingAccommodationPreview}</span>
          </div>
        )}

        {!needsTypeSelection && !previewLoading && previewError && (
          <div className="amst-divi-booking__state amst-divi-booking__state--error">
            <p>{previewError}</p>
            <button type="button" className="amst-divi-booking__retry" onClick={handleRetryPreview}>
              {labels.retryAction}
            </button>
          </div>
        )}

        {!needsTypeSelection && !previewLoading && !previewError && (
          <div
            className="amst-divi-booking__preview"
            inert={true}
            dangerouslySetInnerHTML={{ __html: previewHtml }}
          />
        )}
      </div>
    </ModuleContainer>
  )
}
