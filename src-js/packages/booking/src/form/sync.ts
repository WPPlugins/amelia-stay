import * as interactivity from '@wordpress/interactivity'

type Sync = <T extends (...args: never[]) => unknown>(fn: T) => T
export const withSyncEvent: Sync =
  (interactivity as { withSyncEvent?: Sync }).withSyncEvent ?? ((fn) => fn)
