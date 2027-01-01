/**
 * WordPress's skip links ("Skip to main content", "Skip to toolbar") point at an element by its
 * id (`#wpbody-content`). The admin pages route on the hash, so following one would change the
 * route instead: the link moves the focus to its target and leaves the hash alone.
 */
export const keepInPageAnchors = (root: Document = document) => {
  root.addEventListener(
    'click',
    (event) => {
      const link = (event.target as Element | null)?.closest?.('a[href^="#"]')
      const id = link?.getAttribute('href')?.slice(1) ?? ''
      // A route (`#/…`) or an empty `#` is the router's; only an element's id is handled here.
      const target = id && !id.startsWith('/') ? root.getElementById(id) : null

      if (!target) {
        return
      }

      event.preventDefault()

      if (!target.hasAttribute('tabindex')) {
        target.setAttribute('tabindex', '-1')
      }

      target.focus()
      target.scrollIntoView()
    },
    true,
  )
}
