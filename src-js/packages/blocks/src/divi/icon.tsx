import type { DiviWindow } from './types'

export const DIVI_BOOKING_ICON_NAME = 'ameliastay/booking'
export const DIVI_ACCOMMODATION_ICON_NAME = 'ameliastay/accommodation'

export const diviBookingBarIcon = (
  <svg width="20" height="20" viewBox="0 0 36 36" fill="none" aria-hidden="true">
    <g transform="translate(2.3034 1.34315)">
      <path
        d="M16.9822 2.50718V13.3989C16.9822 14.2973 17.462 15.1256 18.239 15.5716L27.6576 20.9708C29.3221 21.9251 31.3932 20.72 31.3932 18.7982V7.95797C31.3932 7.06393 30.9178 6.23782 30.1451 5.7908L20.7265 0.338913C19.062 -0.624152 16.9811 0.579953 16.9811 2.50608L16.9822 2.50718Z"
        fill="#6D2E6B"
      />
      <path
        d="M14.4111 2.50718V13.3989C14.4111 14.2973 13.9313 15.1256 13.1543 15.5716L3.73566 20.9708C2.07117 21.9251 0.000121117 20.72 0.000121117 18.7982V7.95797C0.000121117 7.06393 0.475535 6.23782 1.24822 5.7908L10.6668 0.338913C12.3313 -0.624152 14.4122 0.579953 14.4122 2.50608L14.4111 2.50718Z"
        fill="#8A5889"
      />
      <path
        d="M14.3191 17.726L4.84689 23.156C3.17475 24.1147 3.16929 26.5306 4.83815 27.4958L14.3103 32.9784C15.083 33.4254 16.0349 33.4254 16.8065 32.9784L26.2787 27.4958C27.9475 26.5306 27.9421 24.1147 26.2699 23.156L16.7978 17.726C16.0295 17.2856 15.0874 17.2856 14.3191 17.726Z"
        fill="#C5ABC4"
      />
    </g>
  </svg>
)

const DiviModuleLibraryIcon = () => (
  <g transform="scale(0.444444)">
    <g transform="translate(2.3034 1.34315)">
      <path
        d="M16.9822 2.50718V13.3989C16.9822 14.2973 17.462 15.1256 18.239 15.5716L27.6576 20.9708C29.3221 21.9251 31.3932 20.72 31.3932 18.7982V7.95797C31.3932 7.06393 30.9178 6.23782 30.1451 5.7908L20.7265 0.338913C19.062 -0.624152 16.9811 0.579953 16.9811 2.50608L16.9822 2.50718Z"
        fill="#6D2E6B"
      />
      <path
        d="M14.4111 2.50718V13.3989C14.4111 14.2973 13.9313 15.1256 13.1543 15.5716L3.73566 20.9708C2.07117 21.9251 0.000121117 20.72 0.000121117 18.7982V7.95797C0.000121117 7.06393 0.475535 6.23782 1.24822 5.7908L10.6668 0.338913C12.3313 -0.624152 14.4122 0.579953 14.4122 2.50608L14.4111 2.50718Z"
        fill="#8A5889"
      />
      <path
        d="M14.3191 17.726L4.84689 23.156C3.17475 24.1147 3.16929 26.5306 4.83815 27.4958L14.3103 32.9784C15.083 33.4254 16.0349 33.4254 16.8065 32.9784L26.2787 27.4958C27.9475 26.5306 27.9421 24.1147 26.2699 23.156L16.7978 17.726C16.0295 17.2856 15.0874 17.2856 14.3191 17.726Z"
        fill="#C5ABC4"
      />
    </g>
  </g>
)

export const registerBookingDiviIcon = (): void => {
  if (typeof window === 'undefined') {
    return
  }

  const addFilter = (window as DiviWindow).vendor?.wp?.hooks?.addFilter
  if (typeof addFilter !== 'function') {
    return
  }

  addFilter('divi.iconLibrary.icon.map', 'ameliastay.diviBookingIcon', (icons) => ({
    ...icons,
    [DIVI_BOOKING_ICON_NAME]: {
      name: DIVI_BOOKING_ICON_NAME,
      viewBox: '0 0 16 16',
      component: DiviModuleLibraryIcon,
    },
    [DIVI_ACCOMMODATION_ICON_NAME]: {
      name: DIVI_ACCOMMODATION_ICON_NAME,
      viewBox: '0 0 16 16',
      component: DiviModuleLibraryIcon,
    },
  }))
}
