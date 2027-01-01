import { mkdirSync, rmSync, writeFileSync } from 'node:fs'
import { fileURLToPath, URL } from 'node:url'
import { build } from 'vite'
import { outputGuard } from '../../config/output-guard.mjs'

const WORDPRESS_EXTERNALS = {
  '@wordpress/blocks': 'wp.blocks',
  '@wordpress/block-editor': 'wp.blockEditor',
  '@wordpress/components': 'wp.components',
  '@wordpress/element': 'wp.element',
  '@wordpress/i18n': 'wp.i18n',
  '@wordpress/server-side-render': 'wp.serverSideRender',
}

const isWatch = process.argv.includes('--watch')
const distDir = fileURLToPath(new URL('./dist', import.meta.url))
const sharedDir = fileURLToPath(new URL('../shared/src', import.meta.url))
const blocksDir = fileURLToPath(new URL('./src', import.meta.url))

const sharedResolve = {
  alias: {
    '@blocks': blocksDir,
    '@shared': sharedDir,
  },
}

const runBuild = async (config) => {
  const plugins = [outputGuard(), ...(config.plugins ?? [])]
  await build({
    configFile: false,
    base: './',
    resolve: sharedResolve,
    ...config,
    plugins,
    build: {
      target: 'es2020',
      minify: 'oxc',
      sourcemap: false,
      cssCodeSplit: false,
      ...(isWatch ? { watch: {} } : {}),
      ...config.build,
    },
  })
}

// 1. Gutenberg booking block (cleans dist/ first).
await runBuild({
  oxc: {
    jsx: {
      runtime: 'automatic',
      importSource: '@blocks/jsx',
    },
  },
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    rollupOptions: {
      input: {
        booking: fileURLToPath(new URL('./src/booking/index.ts', import.meta.url)),
      },
      external: Object.keys(WORDPRESS_EXTERNALS),
      output: {
        format: 'iife',
        name: 'AmeliaStayBookingBlock',
        entryFileNames: '[name].js',
        assetFileNames: 'assets/booking-editor[extname]',
        globals: WORDPRESS_EXTERNALS,
      },
    },
  },
})

// 2. Elementor editor panel controls.
await runBuild({
  build: {
    outDir: 'dist',
    emptyOutDir: false,
    rollupOptions: {
      input: {
        elementor: fileURLToPath(new URL('./src/elementor/index.ts', import.meta.url)),
      },
      output: {
        format: 'iife',
        name: 'AmeliaStayElementorBooking',
        entryFileNames: '[name].js',
        assetFileNames: 'assets/elementor-editor[extname]',
      },
    },
  },
})

// 3. Elementor preview iframe stylesheet.
await runBuild({
  build: {
    outDir: 'dist',
    emptyOutDir: false,
    cssCodeSplit: true,
    rollupOptions: {
      input: {
        'elementor-preview': fileURLToPath(
          new URL('./src/elementor/preview.scss', import.meta.url),
        ),
      },
      output: {
        entryFileNames: '[name].js',
        assetFileNames: 'assets/elementor-preview[extname]',
      },
    },
  },
})

// Remove the empty JS wrapper Vite emits for the standalone SCSS entry.
rmSync(new URL('./dist/elementor-preview.js', import.meta.url), { force: true })

// 4. Divi 5 Visual Builder booking module.
await runBuild({
  oxc: {
    jsx: {
      runtime: 'automatic',
      importSource: '@blocks/jsx',
    },
  },
  resolve: {
    alias: {
      '@wordpress/element': fileURLToPath(new URL('./src/divi/react-bridge.ts', import.meta.url)),
      '@blocks': blocksDir,
      '@shared': sharedDir,
    },
  },
  build: {
    outDir: 'dist',
    emptyOutDir: false,
    rollupOptions: {
      input: {
        divi: fileURLToPath(new URL('./src/divi/index.ts', import.meta.url)),
      },
      output: {
        format: 'iife',
        name: 'AmeliaStayDiviBooking',
        entryFileNames: '[name].js',
        assetFileNames: 'assets/divi-editor[extname]',
      },
    },
  },
})

mkdirSync(distDir, { recursive: true })
writeFileSync(new URL('./dist/asset-version.txt', import.meta.url), Date.now().toString(36))
