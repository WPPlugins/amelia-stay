import type { GatewayLoaders } from './types'

/**
 * One chunk per gateway with a stable name, loaded only when enabled.
 */
export const gatewayLoaders: GatewayLoaders = {
  square: () => import('./square').then((module) => module.createSquareGateway),
}
