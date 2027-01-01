export const useSettingsAccess = () => ({
  canManageSettings: computed(
    () => window.ameliaStayAdmin?.settingsPermissions?.canManage === true,
  ),
})
