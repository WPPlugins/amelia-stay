/**
 * The payment page appends these to `return_url`. They belong to the booking that came back, and the
 * client secret must not stay in the address bar once the page has read it.
 */
export const PAYMENT_RETURN_PARAMS: readonly string[] = [
  'payment_intent',
  'payment_intent_client_secret',
  'redirect_status',
]

/** Removes them from `url` in place; true when there was one to remove. */
export const deleteReturnParams = (url: URL): boolean => {
  const present = PAYMENT_RETURN_PARAMS.filter((name) => url.searchParams.has(name))
  present.forEach((name) => url.searchParams.delete(name))

  return present.length > 0
}
