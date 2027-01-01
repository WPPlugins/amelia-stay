import type { RouteRecordRaw } from 'vue-router'

const CATCH_ALL = '/:pathMatch(.*)*'

/**
 * A page's routes with a last one for any address they do not know (a hand-typed or stale link,
 * WordPress's own `#wpbody-content`): it goes to the page's start instead of an empty page. A page
 * with its own catch-all (Guests, which also says the link was wrong) keeps it.
 */
export const withFallbackRoute = (routes: RouteRecordRaw[]): RouteRecordRaw[] =>
  routes.some((route) => route.path === CATCH_ALL)
    ? routes
    : [...routes, { path: CATCH_ALL, redirect: '/' }]
