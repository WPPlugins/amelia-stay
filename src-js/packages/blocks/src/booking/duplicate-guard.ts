import { useEffect, useState } from '@wordpress/element'
import { countFormBlocksInTree } from './options'

interface WpBlockEditorWindow extends Window {
  wp?: {
    data?: {
      select?: (store: string) => {
        getBlocks?: () => unknown
      }
      subscribe?: (listener: () => void) => () => void
    }
  }
}

const readHasDuplicateFormBlock = (): boolean => {
  if (typeof window === 'undefined') {
    return false
  }

  const blocks = (window as WpBlockEditorWindow).wp?.data
    ?.select?.('core/block-editor')
    ?.getBlocks?.()
  return countFormBlocksInTree(blocks) > 1
}

export const useHasDuplicateFormBlock = (): boolean => {
  const [hasDuplicate, setHasDuplicate] = useState<boolean>(() => readHasDuplicateFormBlock())

  useEffect(() => {
    if (typeof window === 'undefined') {
      return
    }

    const subscribe = (window as WpBlockEditorWindow).wp?.data?.subscribe
    setHasDuplicate(readHasDuplicateFormBlock())

    if (typeof subscribe !== 'function') {
      return
    }

    return subscribe(() => {
      const next = readHasDuplicateFormBlock()
      setHasDuplicate((prev) => (prev === next ? prev : next))
    })
  }, [])

  return hasDuplicate
}
