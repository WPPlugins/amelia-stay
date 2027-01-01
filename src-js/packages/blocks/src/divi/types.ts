import type { ComponentType, ReactNode } from '@wordpress/element'

export interface DiviInnerContentAttr {
  innerContent?: {
    desktop?: {
      value?: unknown
    }
    value?: unknown
  }
  desktop?: {
    value?: unknown
  }
  value?: unknown
}

export interface BookingDiviModuleAttrs {
  module?: {
    decoration?: Record<string, unknown>
    meta?: {
      adminLabel?: {
        desktop?: {
          value?: string
        }
      }
    }
  }
  propertyId?: DiviInnerContentAttr
  accommodationTypeId?: DiviInnerContentAttr
  ratePlanId?: DiviInnerContentAttr
  [key: string]: unknown
}

export interface DiviModuleElements {
  styleComponents?: (args: { attrName: string }) => ReactNode
  style?: (args: { attrName: string; styleProps?: Record<string, unknown> }) => ReactNode
  scriptData?: (args: { attrName: string }) => ReactNode
}

export interface DiviEditProps {
  attrs: BookingDiviModuleAttrs
  id: string
  name: string
  elements: DiviModuleElements
}

export interface DiviSettingsContentProps {
  attrs: BookingDiviModuleAttrs
  defaultSettingsAttrs?: BookingDiviModuleAttrs
  id?: string
  moduleId?: string
}

export interface DiviModuleStylesProps {
  elements: DiviModuleElements
  settings?: {
    disabledModuleVisibility?: unknown
  }
  mode?: string
  state?: string
  noStyleTag?: boolean
}

export interface DiviModuleScriptDataProps {
  elements: DiviModuleElements
}

export interface DiviFieldConfigItem {
  groupName: string
  priority: number
  render: boolean
  attrName: string
  label: string
  description: string
  features?: Record<string, boolean>
  component: {
    name: string
    type: string
    props?: Record<string, unknown>
  }
}

export interface DiviAttributeMetadata {
  type: string
  selector?: string
  default?: Record<string, unknown>
  settings?: {
    meta?: Record<string, unknown>
    advanced?: Record<string, unknown>
    decoration?: Record<string, unknown>
    innerContent?: {
      groupType: string
      item: DiviFieldConfigItem
    }
  }
}

export interface DiviModuleMetadata {
  name: string
  title: string
  titles: string
  category: string
  moduleClassName: string
  moduleOrderClassName: string
  moduleIcon: string
  attributes: {
    module: DiviAttributeMetadata
    propertyId: DiviAttributeMetadata
    accommodationTypeId: DiviAttributeMetadata
    ratePlanId: DiviAttributeMetadata
    [key: string]: DiviAttributeMetadata
  }
}

export interface DiviSelectOptionsMap {
  [value: string]: {
    label: string
  }
}

export interface DiviModuleRegistrationConfig {
  metadata: DiviModuleMetadata
  renderers: {
    edit: ComponentType<DiviEditProps>
  }
  placeholderContent: BookingDiviModuleAttrs
  settings: {
    content: ComponentType<DiviSettingsContentProps>
  }
}

export interface DiviWindow extends Window {
  vendor?: {
    wp?: {
      hooks?: {
        addAction?: (hookName: string, namespace: string, callback: () => void) => void
        didAction?: (hookName: string) => number
        addFilter?: (
          hookName: string,
          namespace: string,
          callback: (value: Record<string, unknown>) => Record<string, unknown>,
        ) => void
      }
      data?: {
        dispatch?: (store: string) => {
          editModuleAttribute?: (args: {
            id: string
            attrName: string
            value: unknown
            subName?: string | boolean | null
          }) => void
        }
        select?: (store: string) => {
          getModal?: (name: string) => { owner?: string } | undefined
        }
      }
    }
  }
  divi?: {
    module?: {
      ModuleContainer: ComponentType<Record<string, unknown>>
      StyleContainer: ComponentType<Record<string, unknown>>
      elementClassnames: (args: { attrs: Record<string, unknown> }) => string
      GroupContainer: ComponentType<{ id: string; title: string; children?: ReactNode }>
      FieldContainer: ComponentType<{
        attrName: string
        label: string
        description?: string
        defaultAttr?: unknown
        children?: ReactNode
      }>
    }
    moduleLibrary?: {
      registerModule: (
        metadata: DiviModuleMetadata,
        moduleConfig: DiviModuleRegistrationConfig,
      ) => void
    }
    fieldLibrary?: {
      Select: ComponentType<{
        name: string
        options: DiviSelectOptionsMap
        disabled?: boolean
      }>
    }
    data?: {
      dispatch?: (store: string) => {
        editModuleAttribute?: (args: {
          id: string
          attrName: string
          value: unknown
          subName?: string | boolean | null
        }) => void
      }
    }
  }
}
