import { Fragment } from '@wordpress/element'
import type {
  BookingDiviModuleAttrs,
  DiviModuleScriptDataProps,
  DiviModuleStylesProps,
  DiviWindow,
} from './types'

export const BookingDiviModuleStyles = ({
  elements,
  settings,
  mode,
  state,
  noStyleTag,
}: DiviModuleStylesProps) => {
  const StyleContainer = (window as DiviWindow).divi?.module?.StyleContainer
  if (!StyleContainer) {
    return null
  }

  return (
    <StyleContainer mode={mode} state={state} noStyleTag={noStyleTag}>
      {elements?.style?.({
        attrName: 'module',
        styleProps: {
          disabledOn: {
            disabledModuleVisibility: settings?.disabledModuleVisibility,
          },
        },
      })}
    </StyleContainer>
  )
}

export const BookingDiviScriptData = ({ elements }: DiviModuleScriptDataProps) => (
  <Fragment>
    {elements?.scriptData?.({
      attrName: 'module',
    })}
  </Fragment>
)

export const bookingDiviClassnames = ({
  classnamesInstance,
  attrs,
}: {
  classnamesInstance?: { add?: (classnames: string) => void }
  attrs?: BookingDiviModuleAttrs
}): void => {
  const elementClassnames = (window as DiviWindow).divi?.module?.elementClassnames
  if (!classnamesInstance?.add || !elementClassnames) {
    return
  }

  classnamesInstance.add(
    elementClassnames({
      attrs: attrs?.module?.decoration ?? {},
    }),
  )
}
