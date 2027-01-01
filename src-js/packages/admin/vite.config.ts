import * as vueApi from 'vue'
import * as vueRouterApi from 'vue-router'
import * as piniaApi from 'pinia'
import { outputGuard } from '../../config/output-guard.mjs'
import { createAdminViteConfig } from './vite.config.shared.ts'

/** The release build of the admin app, output in dist/. */
export default createAdminViteConfig({
  base: './',
  build: {
    sourcemap: false,
    rollupOptions: {
      output: {
        entryFileNames: '[name].js',
        chunkFileNames: '[name].js',
      },
    },
  },
  outDir: 'dist',
  plugins: [
    outputGuard({
      apiNames: [
        ...Object.keys(vueApi),
        ...Object.keys(vueRouterApi),
        ...Object.keys(piniaApi),
        'useI18n',
      ],
    }),
  ],
})
