import type { ComponentType, JSXElement, ReactNode } from '@wordpress/element'

interface DiviReactRuntime {
  Fragment: ComponentType<{ children?: ReactNode }>
  createElement: (
    type: unknown,
    props?: Record<string, unknown> | null,
    ...children: ReactNode[]
  ) => JSXElement
  useState: <T>(initialState: T | (() => T)) => [T, (value: T | ((prevState: T) => T)) => void]
  useEffect: (effect: () => void | (() => void), deps?: readonly unknown[]) => void
  useMemo: <T>(factory: () => T, deps: readonly unknown[]) => T
  useCallback: <T extends (...args: never[]) => unknown>(callback: T, deps: readonly unknown[]) => T
  useRef: <T>(initialValue: T) => { current: T }
}

interface DiviReactWindow extends Window {
  vendor?: {
    React?: DiviReactRuntime
  }
  React?: DiviReactRuntime
  wp?: {
    element?: DiviReactRuntime
  }
}

const getRuntime = (): DiviReactRuntime => {
  const win = typeof window !== 'undefined' ? (window as DiviReactWindow) : undefined
  const runtime = win?.vendor?.React ?? win?.React ?? win?.wp?.element
  if (!runtime) {
    throw new Error('Divi 5 React runtime is not available.')
  }
  return runtime
}

const getOptionalRuntime = (): DiviReactRuntime | undefined => {
  const win = typeof window !== 'undefined' ? (window as DiviReactWindow) : undefined
  return win?.vendor?.React ?? win?.React ?? win?.wp?.element
}

export const Fragment: ComponentType<{ children?: ReactNode }> = (getOptionalRuntime()?.Fragment ??
  Symbol.for('react.fragment')) as unknown as ComponentType<{ children?: ReactNode }>

export const createElement = (
  type: unknown,
  props?: Record<string, unknown> | null,
  ...children: ReactNode[]
): JSXElement => {
  const runtime = getRuntime()
  const resolvedType = type === Fragment ? runtime.Fragment : type
  return runtime.createElement(resolvedType, props, ...children)
}

export const useState = <T>(
  initialState: T | (() => T),
): [T, (value: T | ((prevState: T) => T)) => void] => getRuntime().useState(initialState)

export const useEffect = (effect: () => void | (() => void), deps?: readonly unknown[]): void => {
  getRuntime().useEffect(effect, deps)
}

export const useMemo = <T>(factory: () => T, deps: readonly unknown[]): T =>
  getRuntime().useMemo(factory, deps)

export const useCallback = <T extends (...args: never[]) => unknown>(
  callback: T,
  deps: readonly unknown[],
): T => getRuntime().useCallback(callback, deps)

export const useRef = <T>(initialValue?: T): { current: T } =>
  getRuntime().useRef(initialValue as T)
