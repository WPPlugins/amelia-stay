import { translate } from '@admin/config/i18n'
const utilName = () => {
  const getFullName = (
    firstName: string | null | undefined,
    lastName: string | null | undefined,
  ) => {
    return `${firstName ?? ''} ${lastName ?? ''}`.trim() || translate('common.emptyValue')
  }

  return { getFullName }
}

export default utilName
