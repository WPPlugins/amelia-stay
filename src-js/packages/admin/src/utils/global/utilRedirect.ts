const utilRedirect = () => {
  const redirectToWordPressAdminPage = (
    page: string,
    hash?: string,
    params?: Record<string, string>,
  ): void => {
    window.location.href = getRedirectLink(page, hash, params)
  }

  const getRedirectLink = (
    page: string,
    hash?: string,
    params?: Record<string, string>,
  ): string => {
    const queryParams = params ? `&${new URLSearchParams(params).toString()}` : ''
    const hashFragment = hash ? `#${hash}` : ''

    return `admin.php?page=${encodeURIComponent(page)}${queryParams}${hashFragment}`
  }

  return { redirectToWordPressAdminPage, getRedirectLink }
}

export default utilRedirect
