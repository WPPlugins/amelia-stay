type ButtonPriority =
  | 'primary'
  | 'secondary'
  | 'success'
  | 'warning'
  | 'danger'
  | 'white'
  | 'yellow'
  | 'envato'

type ButtonType = 'fill' | 'border' | 'ghost'
type ButtonIconType = 'fill' | 'line' | 'outline'
type ButtonIconCategory = 'global' | 'arrows' | 'flags' | 'online-channels'

type ContextMenuPredicate = ((id?: number | null) => boolean) | boolean
type ContextMenuLabel = ((id?: number | null) => string) | string
type ContextMenuIcon = ((id?: number | null) => string) | string

export interface ContextMenuAction {
  danger?: ContextMenuPredicate
  divided?: ContextMenuPredicate
  grouped?: boolean
  handler?: (id?: number | null) => void
  icon?: ContextMenuIcon
  iconCategory?: ButtonIconCategory
  iconColor?: string
  iconOnly?: boolean
  iconType?: ButtonIconType
  isHidden?: (id?: number | null) => boolean
  isDisabled?: (id?: number | null) => boolean
  disabledReason?: ContextMenuLabel
  isSelected?: () => boolean
  label?: ContextMenuLabel
  permission?: string
  priority?: ButtonPriority
  showArrow?: boolean
  tooltipDisabled?: boolean
  type?: ButtonType
  value?: string
}
