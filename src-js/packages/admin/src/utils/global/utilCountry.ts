import { utilCountries } from 'amelia-booking-ui'
import { translate } from '@admin/config/i18n'

type CountryOption = {
  icon: string | null
  label: string
  value: string
}

const countryCodes = [
  'AD',
  'AE',
  'AF',
  'AG',
  'AI',
  'AL',
  'AM',
  'AO',
  'AR',
  'AS',
  'AT',
  'AU',
  'AW',
  'AX',
  'AZ',
  'BA',
  'BB',
  'BD',
  'BE',
  'BF',
  'BG',
  'BH',
  'BI',
  'BJ',
  'BL',
  'BM',
  'BN',
  'BO',
  'BQ',
  'BR',
  'BS',
  'BT',
  'BW',
  'BY',
  'BZ',
  'CA',
  'CC',
  'CD',
  'CF',
  'CG',
  'CH',
  'CI',
  'CK',
  'CL',
  'CM',
  'CN',
  'CO',
  'CR',
  'CU',
  'CV',
  'CW',
  'CY',
  'CZ',
  'DE',
  'DJ',
  'DK',
  'DM',
  'DO',
  'DZ',
  'EC',
  'EE',
  'EG',
  'EH',
  'ER',
  'ES',
  'ET',
  'EU',
  'FI',
  'FJ',
  'FK',
  'FM',
  'FO',
  'FR',
  'GA',
  'GB',
  'GD',
  'GE',
  'GF',
  'GG',
  'GH',
  'GI',
  'GL',
  'GM',
  'GN',
  'GP',
  'GQ',
  'GR',
  'GT',
  'GU',
  'GW',
  'GY',
  'HK',
  'HN',
  'HR',
  'HT',
  'HU',
  'ID',
  'IE',
  'IL',
  'IM',
  'IN',
  'IO',
  'IQ',
  'IR',
  'IS',
  'IT',
  'JE',
  'JM',
  'JO',
  'JP',
  'KE',
  'KG',
  'KH',
  'KI',
  'KM',
  'KN',
  'KP',
  'KR',
  'KW',
  'KY',
  'KZ',
  'LA',
  'LB',
  'LC',
  'LI',
  'LK',
  'LR',
  'LS',
  'LT',
  'LU',
  'LV',
  'LY',
  'MA',
  'MC',
  'MD',
  'ME',
  'MG',
  'MH',
  'MK',
  'ML',
  'MM',
  'MN',
  'MO',
  'MP',
  'MQ',
  'MR',
  'MS',
  'MT',
  'MU',
  'MV',
  'MW',
  'MX',
  'MY',
  'MZ',
  'NA',
  'NC',
  'NE',
  'NF',
  'NG',
  'NI',
  'NL',
  'NO',
  'NP',
  'NR',
  'NU',
  'NZ',
  'OM',
  'PA',
  'PE',
  'PF',
  'PG',
  'PH',
  'PK',
  'PL',
  'PR',
  'PS',
  'PT',
  'PW',
  'PY',
  'QA',
  'RE',
  'RO',
  'RS',
  'RU',
  'RW',
  'SA',
  'SB',
  'SC',
  'SD',
  'SE',
  'SG',
  'SI',
  'SJ',
  'SK',
  'SL',
  'SM',
  'SN',
  'SO',
  'SR',
  'SS',
  'ST',
  'SV',
  'SX',
  'SY',
  'SZ',
  'TA',
  'TC',
  'TD',
  'TG',
  'TH',
  'TJ',
  'TK',
  'TL',
  'TM',
  'TN',
  'TO',
  'TR',
  'TT',
  'TV',
  'TW',
  'TZ',
  'UA',
  'UG',
  'US',
  'UY',
  'UZ',
  'VA',
  'VC',
  'VE',
  'VG',
  'VI',
  'VN',
  'VU',
  'WF',
  'WS',
  'XK',
  'YE',
  'YT',
  'ZA',
  'ZM',
  'ZW',
]

const nationalityExcludedCountryCodes = new Set([
  'AI',
  'AS',
  'AW',
  'AX',
  'BL',
  'BM',
  'BQ',
  'CC',
  'CK',
  'CW',
  'EH',
  'EU',
  'FK',
  'FO',
  'GF',
  'GG',
  'GI',
  'GL',
  'GP',
  'GU',
  'HK',
  'IM',
  'IO',
  'JE',
  'KY',
  'MO',
  'MP',
  'MQ',
  'MS',
  'NC',
  'NF',
  'NU',
  'PF',
  'PR',
  'RE',
  'SJ',
  'SX',
  'TA',
  'TC',
  'TK',
  'VG',
  'VI',
  'WF',
  'YT',
])

const displayNames =
  typeof Intl.DisplayNames === 'function' ? new Intl.DisplayNames(['en'], { type: 'region' }) : null

const utilCountry = () => {
  const { getThreeLetterCode } = utilCountries()

  const normalizeCountryCode = (code: string) => code.trim().toUpperCase()

  const createDisplayNames = (locale = 'en') => {
    if (typeof Intl.DisplayNames !== 'function') {
      return displayNames
    }

    try {
      return new Intl.DisplayNames([locale], { type: 'region' })
    } catch {
      return displayNames
    }
  }

  const getCountryLabel = (
    code: string | null | undefined,
    emptyLabel = translate('common.emptyValue'),
    locale = 'en',
    localizedDisplayNames = createDisplayNames(locale),
  ) => {
    if (!code) {
      return emptyLabel
    }

    const normalizedCode = normalizeCountryCode(code)
    try {
      const intlLabel = localizedDisplayNames?.of(normalizedCode)

      if (intlLabel) {
        return intlLabel
      }
    } catch {
      // Ignore invalid/unsupported region codes and continue to code fallback.
    }

    return normalizedCode
  }

  const buildCountryOptions = (
    sourceCodes: string[],
    locale = 'en',
    additionalCodes: string[] = [],
  ): CountryOption[] => {
    const normalizedCodes = [
      ...new Set(
        [...sourceCodes, ...additionalCodes]
          .filter(Boolean)
          .map((code) => normalizeCountryCode(code)),
      ),
    ]
    const localizedDisplayNames = createDisplayNames(locale)

    return normalizedCodes
      .map((code) => ({
        value: code,
        label: getCountryLabel(code, code, locale, localizedDisplayNames),
        icon: getCountryFlagIcon(code),
      }))
      .sort((left, right) => left.label.localeCompare(right.label, locale, { sensitivity: 'base' }))
  }

  const getCountryOptions = (locale = 'en', additionalCodes: string[] = []): CountryOption[] =>
    buildCountryOptions(countryCodes, locale, additionalCodes)

  const getNationalityOptions = (locale = 'en', additionalCodes: string[] = []): CountryOption[] =>
    buildCountryOptions(
      countryCodes.filter((code) => !nationalityExcludedCountryCodes.has(code)),
      locale,
      additionalCodes,
    )

  const getCountryFlagIcon = (code: string | null | undefined) => {
    if (!code) {
      return null
    }

    const normalizedCode = normalizeCountryCode(code)

    if (normalizedCode.length === 3) {
      return normalizedCode.toLowerCase()
    }

    if (normalizedCode.length !== 2) {
      return null
    }

    return getThreeLetterCode(normalizedCode)?.toLowerCase() ?? null
  }

  return { getCountryFlagIcon, getCountryLabel, getCountryOptions, getNationalityOptions }
}

export default utilCountry
