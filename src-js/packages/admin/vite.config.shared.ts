import { readFileSync } from 'node:fs'
import { fileURLToPath, URL } from 'node:url'
import { type PluginOption, type UserConfig, defineConfig } from 'vite'
import { v4wp } from '@kucrut/vite-for-wp'
import vue from '@vitejs/plugin-vue'
import Components from 'unplugin-vue-components/vite'
import AutoImport from 'unplugin-auto-import/vite'
import svgLoader from 'vite-svg-loader'

type AdminViteConfigOptions = {
  base?: UserConfig['base']
  build?: UserConfig['build']
  outDir?: string
  /** Plugins that run before the common ones. */
  plugins?: PluginOption[]
}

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

/** The Roboto licence (Apache-2.0), shipped next to the built fonts. */
export const robotoLicense = fileURLToPath(
  new URL('./src/assets/fonts/roboto/LICENSE.txt', import.meta.url),
)

const robotoLicensePlugin = (): PluginOption => ({
  name: 'ameliastay-roboto-license',
  apply: 'build',
  generateBundle() {
    this.emitFile({
      type: 'asset',
      fileName: 'assets/Roboto-LICENSE.txt',
      source: readFileSync(robotoLicense),
    })
  },
})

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

export const createAdminViteConfig = ({
  base = './',
  build = {},
  outDir = 'dist',
  plugins = [],
}: AdminViteConfigOptions) =>
  defineConfig({
    base,
    plugins: [
      v4wp({
        input: 'src/main.ts',
        outDir,
      }) as unknown as PluginOption,
      stableAssetVersionPlugin(),
      robotoLicensePlugin(),
      ...plugins,
      vue(),
      svgLoader() as PluginOption,
      Components({
        dirs: ['src'],
        dts: 'src/components.d.ts',
        resolvers: [
          (componentName) => {
            if (/^Am[A-Z]/.test(componentName)) {
              return {
                name: componentName,
                from: 'amelia-booking-ui',
              }
            }
          },
        ],
      }) as PluginOption,
      AutoImport({
        imports: ['vue', 'vue-router', 'pinia', { 'vue-i18n': ['useI18n'] }],
        dirs: ['src/utils', 'src/types', 'src/stores', 'src/composables', 'src/constants'],
        dts: 'src/auto-imports.d.ts',
        vueTemplate: true,
        eslintrc: {
          enabled: true,
        },
      }) as PluginOption,
    ],
    server: {
      port: 5175,
      strictPort: true,
      cors: {
        origin: true,
        credentials: true,
      },
    },
    resolve: {
      alias: {
        '@admin': fileURLToPath(new URL('./src', import.meta.url)),
        '@shared': fileURLToPath(new URL('../shared/src', import.meta.url)),
      },
    },
    build: stableBuildConfig(build),
    css: {
      preprocessorOptions: {
        scss: {
          additionalData: `
          @use "@admin/assets/scss/abstracts/_all.scss" as *;
        `,
        },
      },
    },
  })
