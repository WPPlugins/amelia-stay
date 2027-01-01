import { fileURLToPath, URL } from 'node:url'
import { type PluginOption, type UserConfig, defineConfig } from 'vite'

/*
 * Build of the guest booking script module (`@ameliastay/booking`).
 *
 * Output contract (FrontendAssets in PHP and the release ZIP rely on it):
 *   dist/booking.js         ES module entry; `@wordpress/interactivity` stays an import
 *   dist/<name>.js          lazy chunks with stable names (square.js, phone.js, …)
 *   dist/assets/style.css   structure the form needs to work (always loaded)
 *   dist/assets/theme.css   the form's look (a theme can switch it off)
 *   dist/asset-version.txt  cache-busting version, also appended to chunk imports
 *
 * `stableAssetVersionPlugin` and `stableBuildConfig` are copies of the helpers in
 * `packages/admin/vite.config.shared.ts`, which are not exported and pull in Vue tooling.
 */

const stableAssetVersionPlugin = (): PluginOption => {
  const version = Date.now().toString(36)
  const referencedAssetPattern = /(["'`])(\.\/[^"'`?$]+\.(?:js|css)|assets\/[^"'`?$]+\.css)\1/g

  return {
    name: 'ameliastay-stable-asset-version',
    apply: 'build',
    generateBundle(_outputOptions, bundle) {
      Object.values(bundle).forEach((output) => {
        if (output.type !== 'chunk') {
          return
        }

        output.code = output.code.replace(
          referencedAssetPattern,
          (_match, quote: string, assetPath: string) =>
            `${quote}${assetPath}?ver=${version}${quote}`,
        )
      })

      this.emitFile({
        type: 'asset',
        fileName: 'asset-version.txt',
        source: version,
      })
    },
  }
}

const stableBuildConfig = (build: UserConfig['build'] = {}): UserConfig['build'] => ({
  ...build,
  sourcemap: build.sourcemap ?? false,
  minify: build.minify ?? 'oxc',
  cssCodeSplit: build.cssCodeSplit ?? false,
  rollupOptions: {
    ...build.rollupOptions,
    output: {
      entryFileNames: '[name].js',
      chunkFileNames: '[name].js',
      assetFileNames: 'assets/[name][extname]',
      ...(typeof build.rollupOptions?.output === 'object' &&
      !Array.isArray(build.rollupOptions.output)
        ? build.rollupOptions.output
        : {}),
    },
  },
})

const sourceDir = fileURLToPath(new URL('./src/', import.meta.url))

/**
 * Code shared by the entry and its lazy chunks goes to `booking-core.js`, so no chunk imports
 * the entry itself (WordPress loads the entry with its own `?ver=`).
 */
const coreChunk = (id: string): string | undefined => {
  const path = id.replaceAll('\\', '/')
  if (path.includes('/packages/shared/src/')) return 'booking-core'
  if (!path.startsWith(sourceDir.replaceAll('\\', '/'))) return undefined
  const relative = path.slice(sourceDir.length)
  if (relative === 'form/phoneLib.ts') return 'phone'
  if (
    relative === 'index.ts' ||
    /^payment\/gateways\/(?!registry|types)/.test(relative) ||
    relative.endsWith('.scss')
  ) {
    return undefined
  }

  return 'booking-core'
}

type BookingViteConfigOptions = {
  outDir: string
  /** Plugins that run after the common ones. */
  plugins?: PluginOption[]
}

export const createBookingViteConfig = ({
  outDir,
  plugins = [],
}: BookingViteConfigOptions) =>
  defineConfig({
    base: './',
    plugins: [stableAssetVersionPlugin(), ...plugins],
    resolve: {
      alias: {
        '@booking': fileURLToPath(new URL('./src', import.meta.url)),
        '@shared': fileURLToPath(new URL('../shared/src', import.meta.url)),
      },
    },
    build: stableBuildConfig({
      outDir,
      emptyOutDir: true,
      target: 'es2020',
      modulePreload: false,
      // One stylesheet per style entry.
      cssCodeSplit: true,
      rollupOptions: {
        input: {
          booking: fileURLToPath(new URL('./src/index.ts', import.meta.url)),
          style: fileURLToPath(new URL('./src/styles/style.scss', import.meta.url)),
          theme: fileURLToPath(new URL('./src/styles/theme.scss', import.meta.url)),
        },
        external: ['@wordpress/interactivity'],
        output: {
          format: 'es',
          manualChunks: coreChunk,
        },
      },
    }),
  })
