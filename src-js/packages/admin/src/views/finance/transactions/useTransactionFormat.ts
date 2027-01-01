import { DateTime } from 'luxon'
import type {
  TransactionListItem,
  TransactionMethod,
  TransactionStatus,
  TransactionType,
} from '@ameliastay/shared'
import {
  isUnverifiedTransaction,
  signedTransactionCents,
  transactionDateTime,
  transactionMethodLabelKeys,
  transactionStatusLabelKeys,
  woocommerceGatewayTitle,
} from './transactionPresentation'

/** Labels and money/date formatting shared by the list, drawer and dialogs. */
export const useTransactionFormat = () => {
  const { t } = useI18n()
  const { formatPrice } = utilPrice()
  const { formatDate: formatSettingsDate } = utilDateFormatter()
  const { windowSettings } = storeToRefs(useWindowSettingsStore())

  const locale = computed(() => windowSettings.value.wordpress.locale.replace(/_/g, '-'))

  const typeLabel = (type: TransactionType) => t(`finance.transactions.types.${type}`)

  const methodLabel = (method: TransactionMethod) =>
    t(`finance.transactions.methods.${transactionMethodLabelKeys[method]}`)

  /** Method of a row; a WooCommerce row adds its gateway, e.g. "WooCommerce · Credit / Debit Card". */
  const methodText = (item: Pick<TransactionListItem, 'method' | 'reference'>) => {
    const gateway = woocommerceGatewayTitle(item)
    return gateway ? `${methodLabel(item.method)} · ${gateway}` : methodLabel(item.method)
  }

  const statusLabel = (status: TransactionStatus) =>
    t(`finance.transactions.statuses.${transactionStatusLabelKeys[status]}`)

  /** Status of a row; a payment that could not be verified reads so instead of "Failed". */
  const itemStatusLabel = (item: Pick<TransactionListItem, 'status' | 'failure_reason'>) =>
    isUnverifiedTransaction(item)
      ? t('finance.transactions.unverified.status')
      : statusLabel(item.status)

  /** Why a payment could not be verified, naming its gateway (or method when there is none). */
  const unverifiedHint = (item: Pick<TransactionListItem, 'gateway' | 'method' | 'reference'>) =>
    t('finance.transactions.unverified.hint', {
      gateway: item.gateway ? t(`finance.transactions.gateways.${item.gateway}`) : methodText(item),
    })

  const formatMoney = (cents: number, currency: string) =>
    formatPrice(cents / 100, currency, true, true, 2)

  const formatAmount = (item: Pick<TransactionListItem, 'amount_cents' | 'type' | 'currency'>) =>
    formatMoney(signedTransactionCents(item), item.currency)

  /** Calendar date in the property's offset, in the WordPress date format. */
  const formatDate = (value: string) => formatSettingsDate(transactionDateTime(value).toISODate())

  const formatTime = (value: string) =>
    transactionDateTime(value).setLocale(locale.value).toLocaleString(DateTime.TIME_SIMPLE)

  const formatDateTime = (value: string) => `${formatDate(value)}, ${formatTime(value)}`

  /** Compact date for list rows, e.g. "Oct 22, 2026". */
  const formatListDate = (value: string) =>
    transactionDateTime(value).setLocale(locale.value).toLocaleString(DateTime.DATE_MED)

  const formatShortDate = (value: string) =>
    transactionDateTime(value).setLocale(locale.value).toFormat('LLL d')

  return {
    formatAmount,
    formatDate,
    formatDateTime,
    formatListDate,
    formatMoney,
    formatShortDate,
    formatTime,
    itemStatusLabel,
    methodLabel,
    methodText,
    statusLabel,
    typeLabel,
    unverifiedHint,
  }
}
