import { shallowRef } from 'vue'
import type { ICalExternalBlock } from '@ameliastay/shared'
import { readExternalBlockError } from '@admin/components/booking/bookingExternalBlock'

export const useExternalBlockDialog = () => {
  const isOpen = shallowRef(false)
  const blocks = shallowRef<ICalExternalBlock[]>([])
  const roomNumber = shallowRef('')
  const changeRoom = shallowRef(false)
  const close = () => {
    isOpen.value = false
  }
  const open = (
    nextBlocks: ICalExternalBlock[],
    number: string,
    options: { changeRoom: boolean },
  ) => {
    blocks.value = nextBlocks
    roomNumber.value = number
    changeRoom.value = options.changeRoom
    isOpen.value = true
  }
  const handle = (caught: unknown, number: string, options: { changeRoom: boolean }): boolean => {
    const error = readExternalBlockError(caught)
    if (!error) return false
    open(error.blocks, number, options)
    return true
  }
  return { isOpen, blocks, roomNumber, changeRoom, open, close, handle }
}
