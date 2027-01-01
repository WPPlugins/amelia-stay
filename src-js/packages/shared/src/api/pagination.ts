interface PaginationSummary {
  per_page: number
  total: number
}

interface FetchAllPagesOptions<TPage, TItem> {
  fetchPage: (page: number) => Promise<TPage>
  getItems: (page: TPage) => TItem[]
  getPagination: (page: TPage) => PaginationSummary
}

// Far above any real list; a server that never sends a short page stops here with an error.
const MAX_PAGES = 1000

/**
 * All rows of a list whose response has no total: reads pages until one is shorter than `pageSize`.
 * Throws rather than return part of a list when the server repeats a page or never sends the last one.
 */
export const fetchUntilShortPage = async <TItem extends { id: number }>(
  fetchPage: (page: number) => Promise<TItem[]>,
  pageSize: number,
): Promise<TItem[]> => {
  const items: TItem[] = []
  let previousFirstId: number | undefined

  for (let page = 1; page <= MAX_PAGES; page += 1) {
    const rows = await fetchPage(page)
    items.push(...rows)
    if (rows.length < pageSize) return items

    if (rows[0].id === previousFirstId) {
      throw new RangeError(
        `The server returned page ${page - 1} of the list again as page ${page}.`,
      )
    }
    previousFirstId = rows[0].id
  }

  throw new RangeError(`The list has more than ${MAX_PAGES} pages.`)
}

export const fetchAllPages = async <TPage, TItem>({
  fetchPage,
  getItems,
  getPagination,
}: FetchAllPagesOptions<TPage, TItem>): Promise<TItem[]> => {
  const firstPage = await fetchPage(1)
  const items = [...getItems(firstPage)]
  const pagination = getPagination(firstPage)

  if (pagination.per_page <= 0) {
    throw new RangeError('Pagination per_page must be greater than zero.')
  }

  const totalPages = Math.ceil(pagination.total / pagination.per_page)

  for (let page = 2; page <= totalPages; page += 1) {
    items.push(...getItems(await fetchPage(page)))
  }

  return items
}
