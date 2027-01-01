import { AmMessage } from 'amelia-booking-ui'
import { translate } from '@admin/config/i18n'

const utilMedia = () => {
  const openMediaModal = (
    onSelect: (attachments: WpMediaAttachment[]) => void,
    mode: 'gallery' | 'logo' | 'image' = 'gallery',
    droppedImage?: File,
  ): void => {
    const media = window.wp?.media

    if (!media) {
      AmMessage({
        message: translate('common.mediaLibraryUnavailable'),
        type: 'error',
      })
      return
    }

    const frame = media({
      library: {
        type: mode === 'logo' ? ['image/png', 'image/jpeg'] : 'image',
      },
      multiple: mode === 'gallery',
    })

    frame.on('select', () => {
      const selection = frame.state().get('selection')
      const attachments: WpMediaAttachment[] = []

      selection.forEach((item) => {
        attachments.push(item.toJSON())
      })

      if (
        mode === 'logo' &&
        attachments.some((item) => !['image/png', 'image/jpeg'].includes(item.mime ?? ''))
      ) {
        AmMessage({ message: translate('property.general.logoTypeInvalid'), type: 'error' })
        return
      }
      onSelect(mode !== 'gallery' ? attachments.slice(0, 1) : attachments)
    })

    frame.open()
    // WordPress EditorUploader hands files to the open media frame's Plupload instance.
    if (mode === 'image' && droppedImage) {
      const addImage = () => frame.uploader?.uploader?.uploader?.addFile([droppedImage])
      if (frame.uploader?.uploader?.ready) addImage()
      else frame.once('uploader:ready', addImage)
    }
  }

  return {
    openMediaModal,
  }
}

export default utilMedia
