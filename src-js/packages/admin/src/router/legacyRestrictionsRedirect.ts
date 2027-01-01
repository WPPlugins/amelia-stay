import type { RouteLocationNormalized, RouteLocationRaw, RouteRecordRaw } from 'vue-router'

export const getLegacyRestrictionsRedirect = (
  to: Pick<RouteLocationNormalized, 'path' | 'query' | 'hash'>,
): RouteLocationRaw | undefined => {
  const legacyPath = /^\/restrictions(?:\/|$)/.test(to.path)
  const legacyEditor = to.path === '/' && [to.query.editor].flat().includes('restrictions')

  if (!legacyPath && !legacyEditor) return undefined

  const query = { ...to.query }
  delete query.editor

  return { path: '/', query, hash: to.hash, replace: true }
}

// Compatibility redirect only; Restrictions has no separate page or component.
export const legacyRestrictionsRoute: RouteRecordRaw = {
  path: '/restrictions/:pathMatch(.*)*',
  redirect: (to) => getLegacyRestrictionsRedirect(to)!,
}
