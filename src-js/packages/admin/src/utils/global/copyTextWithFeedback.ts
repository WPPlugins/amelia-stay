import { AmMessage } from 'amelia-booking-ui'

export const copyTextWithFeedback = async (
  value: string,
  successMessage: string,
  failureMessage: string,
): Promise<void> => {
  let copied = false

  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(value)
      copied = true
    } else {
      const textArea = document.createElement('textarea')
      textArea.value = value
      textArea.setAttribute('readonly', '')
      textArea.style.position = 'fixed'
      textArea.style.left = '-9999px'
      document.body.appendChild(textArea)
      try {
        textArea.select()
        copied = document.execCommand('copy')
      } finally {
        textArea.remove()
      }
    }
  } catch {
    copied = false
  }

  AmMessage({
    message: copied ? successMessage : failureMessage,
    type: copied ? 'success' : 'error',
  })
}
