import { guestIdDocumentInputSchema, type GuestIdDocument } from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'

export const emptyDocumentFields = () => ({
  id_document_type: '',
  id_document_number: '',
  id_document_country: '',
})
export type DocumentFields = ReturnType<typeof emptyDocumentFields>
export const documentInput = (fields: DocumentFields) => {
  const type = fields.id_document_type
  const number = fields.id_document_number.trim()
  const issuing_country_code = fields.id_document_country
  if (!type && !number && !issuing_country_code) return null
  return guestIdDocumentInputSchema.parse({ type, number, issuing_country_code })
}
export const documentError = (fields: DocumentFields) => {
  const values = [
    fields.id_document_type,
    fields.id_document_number?.trim(),
    fields.id_document_country,
  ]
  if (Array.from(values[1] ?? '').length > 40) return 'tooLong'
  return values.some(Boolean) && !values.every(Boolean) ? 'incomplete' : ''
}
export const formatGuestIdDocument = (
  document: Pick<GuestIdDocument, 'type' | 'number_masked' | 'issuing_country_code'>,
  locale: string,
) => {
  const code = document.issuing_country_code
  return translate('guests.idDocument.summary', {
    type: translate('guests.idDocument.' + document.type),
    number: document.number_masked,
    country: utilCountry().getCountryLabel(code, code, locale.replace(/_/g, '-')),
  })
}
