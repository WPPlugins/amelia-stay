const PREFERENCE_MAX_AGE_SECONDS = 31_536_000

export const utilCookie = () => {
  const getCookie = (name: string): string | null => {
    if (typeof document === 'undefined') {
      return null
    }

    const prefix = `${encodeURIComponent(name)}=`
    const cookie = document.cookie
      .split(';')
      .map((part) => part.trim())
      .find((part) => part.startsWith(prefix))

    if (!cookie) {
      return null
    }

    try {
      return decodeURIComponent(cookie.slice(prefix.length))
    } catch (caught) {
      if (caught instanceof URIError) {
        return null
      }

      throw caught
    }
  }

  const setCookie = (name: string, value: string): void => {
    if (typeof document === 'undefined') {
      return
    }

    const secure = window.location.protocol === 'https:' ? '; Secure' : ''

    document.cookie = `${encodeURIComponent(name)}=${encodeURIComponent(value)}; Max-Age=${PREFERENCE_MAX_AGE_SECONDS}; Path=/; SameSite=Lax${secure}`
  }

  const removeCookie = (name: string): void => {
    if (typeof document === 'undefined') {
      return
    }

    const secure = window.location.protocol === 'https:' ? '; Secure' : ''

    document.cookie = `${encodeURIComponent(name)}=; Max-Age=0; Path=/; SameSite=Lax${secure}`
  }

  return {
    getCookie,
    removeCookie,
    setCookie,
  }
}
