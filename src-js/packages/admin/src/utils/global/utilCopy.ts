import { AmMessage } from 'amelia-booking-ui'

const utilCopy = () => {
  const { t } = useI18n()

  const getCopiedMessage = (type: 'phone' | 'email') => {
    const messages = {
      phone: t('guests.messages.phoneCopied'),
      email: t('guests.messages.emailCopied'),
    }

    return messages[type]
  }

  const copyWithTextArea = (contact: string): boolean => {
    const activeElement =
      document.activeElement instanceof HTMLElement ? document.activeElement : null
    const textArea = document.createElement('textarea')

    textArea.value = contact
    textArea.setAttribute('readonly', '')
    textArea.style.position = 'fixed'
    textArea.style.top = '0'
    textArea.style.left = '-9999px'
    textArea.style.opacity = '0'

    document.body.appendChild(textArea)
    textArea.focus()
    textArea.select()
    textArea.setSelectionRange(0, textArea.value.length)

    const copied = document.execCommand('copy')

    document.body.removeChild(textArea)
    activeElement?.focus()

    return copied
  }

  const showCopiedMessage = (type: 'phone' | 'email') => {
    AmMessage({ message: getCopiedMessage(type) })
  }

  const showCopyFailedMessage = () => {
    AmMessage({ message: t('guests.messages.copyFailed'), type: 'error' })
  }

  const copyWithFallback = (contact: string, type: 'phone' | 'email') => {
    if (typeof document === 'undefined' || !document.createElement) {
      showCopyFailedMessage()
      return
    }

    if (copyWithTextArea(contact)) {
      showCopiedMessage(type)
      return
    }

    showCopyFailedMessage()
  }

  const copyToClipboard = (contact: string, type: 'phone' | 'email') => {
    if (typeof navigator === 'undefined' || !navigator.clipboard?.writeText) {
      copyWithFallback(contact, type)
      return
    }

    void navigator.clipboard
      .writeText(contact)
      .then(() => {
        showCopiedMessage(type)
      })
      .catch(() => {
        copyWithFallback(contact, type)
      })
  }

  return { copyToClipboard }
}

export default utilCopy
