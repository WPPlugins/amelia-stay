import { createApiClient } from '@shared/api/client'
import { getBookingBlockConfig } from '../booking/config'
import { normalizeAccommodationTypeIds } from '../booking/options'
import type { AccommodationBlockAttributes, BookingBlockAttributes } from '../booking/types'

interface BlockRendererResponse {
  rendered?: unknown
}

const deriveBlockRendererUrl = (
  configuredUrl: string,
  restUrl: string,
  blockName: string,
): string => {
  const trimmedPreview = configuredUrl.trim()
  if (trimmedPreview) {
    return trimmedPreview
  }

  const trimmedRest = restUrl.trim().replace(/\/+$/, '')
  if (!trimmedRest) {
    return ''
  }

  const withoutNamespace = trimmedRest.replace(/\/ameliastay\/v1$/, '')
  return `${withoutNamespace}/wp/v2/block-renderer/${blockName}`
}

export const derivePreviewBaseUrl = (previewUrl: string, restUrl: string): string =>
  deriveBlockRendererUrl(previewUrl, restUrl, 'ameliastay/booking')

export const deriveAccommodationPreviewBaseUrl = (
  accommodationPreviewUrl: string,
  restUrl: string,
): string => deriveBlockRendererUrl(accommodationPreviewUrl, restUrl, 'ameliastay/accommodation')

export const buildPreviewRequestParams = (
  attributes: BookingBlockAttributes,
): Record<string, string> => {
  const params: Record<string, string> = {
    context: 'edit',
    'attributes[propertyId]': String(attributes.propertyId),
    'attributes[accommodationTypeId]': String(attributes.accommodationTypeId),
    'attributes[ratePlanId]': String(attributes.ratePlanId),
    _locale: 'user',
  }

  if (attributes.accommodationTypeIds !== undefined) {
    const normalizedIds = normalizeAccommodationTypeIds(attributes.accommodationTypeIds)
    params['attributes[accommodationTypeId]'] = '0'
    normalizedIds.forEach((id, index) => {
      params[`attributes[accommodationTypeIds][${index}]`] = String(id)
    })
  }

  return params
}

export const buildAccommodationPreviewRequestParams = (
  attributes: AccommodationBlockAttributes,
): Record<string, string> => ({
  context: 'edit',
  'attributes[propertyId]': String(attributes.propertyId),
  'attributes[accommodationTypeId]': String(attributes.accommodationTypeId),
  'attributes[ratePlanId]': String(attributes.ratePlanId),
  _locale: 'user',
})

const fetchRenderedBlockHtml = async (
  baseUrl: string,
  nonce: string,
  params: Record<string, string>,
  signal?: AbortSignal,
): Promise<string> => {
  const client = createApiClient({ restUrl: baseUrl, nonce })

  const payload = await client.request<BlockRendererResponse>('', {
    method: 'GET',
    params,
    headers: {
      Accept: 'application/json',
    },
    signal,
  })

  if (!payload || typeof payload.rendered !== 'string') {
    throw new Error('Invalid booking preview response.')
  }

  return payload.rendered
}

export const fetchBookingPreviewHtml = async (
  attributes: BookingBlockAttributes,
  signal?: AbortSignal,
): Promise<string> => {
  const { previewUrl, restUrl, nonce } = getBookingBlockConfig()
  const baseUrl = derivePreviewBaseUrl(previewUrl, restUrl)
  return fetchRenderedBlockHtml(baseUrl, nonce, buildPreviewRequestParams(attributes), signal)
}

export const fetchAccommodationPreviewHtml = async (
  attributes: AccommodationBlockAttributes,
  signal?: AbortSignal,
): Promise<string> => {
  const { accommodationPreviewUrl, restUrl, nonce } = getBookingBlockConfig()
  const baseUrl = deriveAccommodationPreviewBaseUrl(accommodationPreviewUrl, restUrl)
  return fetchRenderedBlockHtml(
    baseUrl,
    nonce,
    buildAccommodationPreviewRequestParams(attributes),
    signal,
  )
}
