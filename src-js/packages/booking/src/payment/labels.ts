/**
 * Guest payment labels. PHP sends them translated (`PaymentLabels::all()`) as `state.labels`;
 * the keys here and in PHP must stay the same.
 */
export const PAYMENT_LABEL_KEYS = [
  'secureSquare',
  'dueNowRestAtProperty',
  'dueNowRestByDate',
  'dueNowFull',
  'nothingNow',
  'depositToProperty',
  'depositToPropertyByDate',
  'fullToProperty',
  'confirmAndPay',
  'bookPayByTransfer',
  'bookPayAtProperty',
  'errorRateLimited',

  'title',
  'tryAgain',
  'methodsLabel',
  'or',
  'squareTitle',
  'squareSubtitle',
  'bankTransferTitle',
  'bankTransferSubtitle',
  'bankTransferHelp',
  'confirmBooking',
  'processing',
  'processingBooking',
  'bookingNumber',
  'bankAccountHolder',
  'bankName',
  'bankAccountNumber',
  'bankReference',
  'bankDueDate',
  'bankAmount',
  'statusSucceeded',
  'statusRequiresAction',
  'statusAwaitingTransfer',
  'statusPending',
  'errorValidation',
  'errorGeneric',
  'errorPaymentFailed',
  'errorCancelled',
  'errorGatewayUnavailable',
  'errorNoMethods',
  'errorChooseMethod',
  'errorQuote',
  'errorNetwork',
  'minimumAmountNote',
  'unavailableForAmount',
  'errorAmountTooSmall',
  'errorBelowMinimum',
] as const

export type PaymentLabelKey = (typeof PAYMENT_LABEL_KEYS)[number]

export type PaymentLabels = Record<PaymentLabelKey, string>

/** Label with `{name}` placeholders filled in. */
export const fill = (text: string, values: Record<string, string>): string =>
  text.replace(/\{(\w+)\}/g, (match, name: string) => values[name] ?? match)

/** Label text, or an empty string when PHP did not send it. */
export const label = (labels: Partial<PaymentLabels> | undefined, key: PaymentLabelKey): string =>
  labels?.[key] ?? ''
