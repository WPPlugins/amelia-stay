import { createApiClient } from '@ameliastay/shared'
import type { EditTableColumn, EditTablePageKeys, PageColumnSettings } from '@admin/types'

interface ApiEnvelope<T> {
  success: boolean
  data: T
  errors: unknown[]
}

interface PageColumnsResponse {
  pageColumnSettings: PageColumnSettings
}

const apiClient = createApiClient()

export const useToolbarStore = defineStore('toolbar', () => {
  const editTableDialogVisible = ref(false)
  const isLoadingEditTable = ref(false)
  const windowSettingsStore = useWindowSettingsStore()

  const showEditTableDialog = () => {
    editTableDialogVisible.value = true
  }

  const hideEditTableDialog = () => {
    editTableDialogVisible.value = false
  }

  const saveEditTable = async (page: EditTablePageKeys, columns: EditTableColumn[]) => {
    isLoadingEditTable.value = true

    try {
      const response = await apiClient.put<ApiEnvelope<PageColumnsResponse>>(
        `admin/settings/page-columns/${page}`,
        { columns },
      )

      if (response.success) {
        windowSettingsStore.setPageColumns(page, response.data.pageColumnSettings[page])
        hideEditTableDialog()
      } else {
        console.error('Failed to update page columns settings.', response.errors)
      }
    } finally {
      isLoadingEditTable.value = false
    }
  }

  return {
    editTableDialogVisible,
    hideEditTableDialog,
    isLoadingEditTable,
    saveEditTable,
    showEditTableDialog,
  }
})
