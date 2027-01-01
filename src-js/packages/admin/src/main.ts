import './assets/scss/main.scss'
import 'amelia-booking-ui/dist/amelia-booking-ui.css'
import App from './App.vue'
import { i18n, translateAmeliaUi } from './config/i18n'
import router from './router'
import { keepInPageAnchors } from './router/inPageAnchors'

const app = createApp(App)
app.use(createPinia())
app.use(i18n)
app.use(router)
app.provide('$t', translateAmeliaUi)

const { loadFonts } = utilFonts()
loadFonts()

keepInPageAnchors()
app.mount('#ameliastay-admin')
