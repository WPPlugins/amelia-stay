import {
  type ComponentType,
  Fragment,
  type JSXElement,
  type ReactNode,
  createElement,
} from '@wordpress/element'

export { Fragment }

export type JsxProps = Record<string, unknown> & {
  children?: ReactNode
}

const buildElement = (
  type: unknown,
  props: JsxProps | null | undefined,
  key: string | number | undefined,
  spreadChildren: boolean,
): JSXElement => {
  const { children, ...rest } = props ?? {}
  const nextProps: Record<string, unknown> = key !== undefined ? { ...rest, key } : rest

  if (children === undefined) {
    return createElement(type, nextProps)
  }

  if (spreadChildren && Array.isArray(children)) {
    return createElement(type, nextProps, ...children)
  }

  return createElement(type, nextProps, children)
}

export const jsx = (type: unknown, props?: JsxProps | null, key?: string | number): JSXElement =>
  buildElement(type, props, key, false)

export const jsxs = (type: unknown, props?: JsxProps | null, key?: string | number): JSXElement =>
  buildElement(type, props, key, true)

export const jsxDEV = (type: unknown, props?: JsxProps | null, key?: string | number): JSXElement =>
  buildElement(type, props, key, true)

export namespace JSX {
  export type Element = JSXElement
  export type ElementType = keyof IntrinsicElements | ComponentType<never>
  export interface IntrinsicAttributes {
    key?: string | number | null
  }
  export interface ElementChildrenAttribute {
    children: ReactNode
  }
  export interface IntrinsicElements {
    [elemName: string]: Record<string, unknown>
  }
}
