import { createApiClient, createTransactionsHttpApi } from '@ameliastay/shared'
import type { TransactionsApi } from '@ameliastay/shared'

let source: TransactionsApi | null = null

/**
 * Data source of the Transactions page: the AMST-157 REST API.
 *
 * The prototype ran on `createTransactionsFixtureApi` behind the same
 * interface; the fixture remains in @ameliastay/shared for tests.
 */
export const transactionsSource = (): TransactionsApi => {
  source ??= createTransactionsHttpApi(createApiClient())

  return source
}
