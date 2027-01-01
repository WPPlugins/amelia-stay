import { createApiClient, listAccommodationTypesPage } from '@ameliastay/shared'
import type { AccommodationTypeListItem } from '@ameliastay/shared'

export const listRatePlanAccommodationTypes = async (propertyId: number) => {
  const client = createApiClient()
  const types: AccommodationTypeListItem[] = []
  for (let page = 1; ; page++) {
    const response = await listAccommodationTypesPage(client, propertyId, { page, per_page: 100 })
    types.push(...response.items)
    if (types.length >= response.total || !response.items.length) return types
  }
}
