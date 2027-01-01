import { fileURLToPath, URL } from 'node:url'
import { outputGuard } from '../../config/output-guard.mjs'
import { createBookingViteConfig } from './vite.config.shared.ts'

/** The release build of the guest booking form, output in dist/. */
export default createBookingViteConfig({
  outDir: fileURLToPath(new URL('./dist', import.meta.url)),
  plugins: [
    outputGuard(),
  ],
})
