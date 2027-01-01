// Characters a spreadsheet skips before it reads a formula.
const unicodeWhitespace = /^[\u0085\u00A0\u1680\u2000-\u200A\u2028\u2029\u202F\u205F\u3000\uFEFF]$/u

export const escapeCsvFormula = (value: string): string => {
  if (/^[\t\r\n]/u.test(value)) return `'${value}`

  let offset = 0
  while (
    offset < value.length &&
    (value.charCodeAt(offset) <= 0x20 || unicodeWhitespace.test(value.charAt(offset)))
  ) {
    offset += 1
  }

  return /^[=+@\-＝＋－＠]/u.test(value.slice(offset)) ? `'${value}` : value
}
