import type { RouteRecordRaw } from 'vue-router'
import { settingsSections } from '@admin/views/settings/settingsSections'

export const settingsRoutes: RouteRecordRaw[] = [
  {
    path: '/',
    name: VIEW_SETTINGS_PAGE,
    component: () => import('../views/settings/SettingsPage.vue'),
    redirect: { name: settingsSections[0].routeName },
    children: settingsSections.map((section) => ({
      path: section.path,
      name: section.routeName,
      component: section.component,
    })),
  },
  // A link to a section that does not exist (yet) must not leave the page empty.
  { path: '/:pathMatch(.*)*', redirect: { name: settingsSections[0].routeName } },
]
