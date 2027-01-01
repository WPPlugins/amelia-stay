import icomoonTtf from '@admin/assets/fonts/icons/icomoon.ttf?url'
import robotoBoldWoff from '@admin/assets/fonts/roboto/Roboto-Bold.woff?url'
import robotoBoldWoff2 from '@admin/assets/fonts/roboto/Roboto-Bold.woff2?url'
import robotoMediumWoff from '@admin/assets/fonts/roboto/Roboto-Medium.woff?url'
import robotoMediumWoff2 from '@admin/assets/fonts/roboto/Roboto-Medium.woff2?url'
import robotoRegularWoff from '@admin/assets/fonts/roboto/Roboto-Regular.woff?url'
import robotoRegularWoff2 from '@admin/assets/fonts/roboto/Roboto-Regular.woff2?url'

const utilFonts = () => {
  const loadFonts = (): void => {
    loadRobotoFonts()
    loadIconFonts()
  }

  const loadRobotoFonts = (): void => {
    if (document.getElementById('ameliastay-roboto-fonts')) {
      return
    }

    const fontFaces = [
      {
        family: 'Roboto',
        weight: 400,
        style: 'normal',
        files: [robotoRegularWoff2, robotoRegularWoff],
        formats: ['woff2', 'woff'],
      },
      {
        family: 'Roboto',
        weight: 500,
        style: 'normal',
        files: [robotoMediumWoff2, robotoMediumWoff],
        formats: ['woff2', 'woff'],
      },
      {
        family: 'Roboto',
        weight: 700,
        style: 'normal',
        files: [robotoBoldWoff2, robotoBoldWoff],
        formats: ['woff2', 'woff'],
      },
    ]

    const style = document.createElement('style')
    style.id = 'ameliastay-roboto-fonts'
    style.textContent = fontFaces
      .map((font) => {
        const srcUrls = font.files
          .map((file, index) => `url('${file}') format('${font.formats[index]}')`)
          .join(', ')

        return `
          @font-face {
            font-family: '${font.family}';
            src: ${srcUrls};
            font-weight: ${font.weight};
            font-style: ${font.style};
          font-display: swap;
          }
        `
      })
      .join('\n')

    document.head.appendChild(style)
  }

  const loadIconFonts = (): void => {
    if (document.getElementById('ameliastay-icon-fonts')) {
      return
    }

    const style = document.createElement('style')
    style.id = 'ameliastay-icon-fonts'
    style.textContent = `
      @font-face {
        font-family: 'icomoon';
        src: url('${icomoonTtf}') format('truetype');
        font-weight: normal;
        font-style: normal;
        font-display: block;
      }
    `

    document.head.appendChild(style)
  }

  return { loadFonts }
}

export default utilFonts
