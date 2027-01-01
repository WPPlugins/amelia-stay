# Amelia Stay: source of the JavaScript and CSS builds

This folder is the complete source of the minified JavaScript and CSS in the plugin's
`packages/admin/dist/` (admin app, Vue 3), `packages/booking/dist/` (guest booking form,
WordPress Interactivity API) and `packages/blocks/dist/` (Gutenberg block, Elementor widget and
Divi module), with the tools that build them, as one pnpm workspace.

## Build

Requirements: Node.js 24 (the release is built with 24.14.1) and pnpm 12.11.2
(`corepack enable` picks it from package.json, or `npm install -g pnpm@12.11.2`).
The install downloads the packages listed in `pnpm-lock.yaml` from the public npm registry.

Run these in this folder, `amelia-stay/src-js/`:

```sh
pnpm install --frozen-lockfile
pnpm run build
```

`pnpm run build` runs the three builds:

| Command | Writes | Same files as |
| --- | --- | --- |
| `pnpm --filter @ameliastay/booking build` | `src-js/packages/booking/dist/` | `packages/booking/dist/` of the plugin (booking) |
| `pnpm --filter @ameliastay/admin build` | `src-js/packages/admin/dist/` | `packages/admin/dist/` of the plugin (admin) |
| `pnpm --filter @ameliastay/blocks build` | `src-js/packages/blocks/dist/` | `packages/blocks/dist/` of the plugin (blocks) |

Every built file is byte for byte the file the plugin ships, except `asset-version.txt` (a
cache-busting value from the build time) and the `?ver=` with that value which the build appends
to chunk and stylesheet imports.

## Layout

- `packages/admin`, `packages/booking`, `packages/blocks`: the three apps, with their Vite
  configurations (`vite.config.ts`, `vite.config.shared.ts`, `build.mjs`).
- `packages/shared`: the REST client, types and helpers they share (`@ameliastay/shared`).
- `config/output-guard.mjs`: a check of the built files. The build fails if an auto-imported helper
  without its import reaches the output.
- `public/img/amelia-logo-header.svg`, `src/Infrastructure/WP/Block/*/block.json` and
  `src/Infrastructure/WP/Divi/*/module.json`: inputs read from the plugin's own folders; the
  plugin ships the same files at the same paths.

The admin app uses two build plugins that add imports the files do not write themselves:
`unplugin-auto-import` (the Vue, Vue Router and Pinia APIs, `useI18n`, and the exports of
`src/utils`, `src/types`, `src/stores`, `src/composables` and `src/constants`) and
`unplugin-vue-components` (the components of `src/`, and the `Am*` components of
`amelia-booking-ui`). Every Sass file starts with
`@use "@admin/assets/scss/abstracts/_all.scss" as *;` (`@admin` is `packages/admin/src`,
`@shared` is `packages/shared/src`). The booking form and the blocks do not bundle the
`@wordpress/*` packages: WordPress provides them.

The icon font is `packages/admin/src/assets/fonts/icons/icomoon.ttf`. It is smaller than 4 KB,
so the build embeds it in `packages/admin/dist/main.js` as a `data:` URL and the plugin has no
separate copy of it. The Roboto fonts and the images are copied to `packages/admin/dist/assets/`.

## Resources and licences

The plugin, and every file of this folder not named below, is GPL-2.0-or-later.

- Roboto (`packages/admin/src/assets/fonts/roboto/*.woff`, `*.woff2`): Roboto 2.137 by
  Google, Apache License 2.0. The licence text is `LICENSE.txt` next to the fonts; the admin
  build copies it next to the built fonts as `packages/admin/dist/assets/Roboto-LICENSE.txt`.
- Icon font (`packages/admin/src/assets/fonts/icons/icomoon.ttf`): Amelia Stay's own icons,
  made into a font with the IcoMoon app; GPL-2.0-or-later like the plugin.
- Images (`packages/admin/src/assets/images/empty-state/`) are our own drawings,
  GPL-2.0-or-later.
- `amelia-booking-ui` (GPL-2.0-or-later, source at https://github.com/melogranoventures/amelia-ui/tree/v0.0.585)
  is one prebuilt file that bundles Element Plus (MIT) and the libraries it and the editor use,
  among them lodash-es, dayjs, async-validator, @ctrl/tinycolor, vue-tel-input,
  libphonenumber-js, TipTap and ProseMirror (all MIT).

See `../THIRD-PARTY-NOTICES.txt` for the copyright notices and full licence texts.

Third-party packages with code in the built files, with their declared licences:

```text
@intlify/core-base 11.4.14 (MIT)
@intlify/message-compiler 11.4.14 (MIT)
@intlify/shared 11.4.14 (MIT)
@vue/compiler-core 3.5.43 (MIT)
@vue/compiler-dom 3.5.43 (MIT)
@vue/reactivity 3.5.43 (MIT)
@vue/runtime-core 3.5.43 (MIT)
@vue/runtime-dom 3.5.43 (MIT)
@vue/shared 3.5.43 (MIT)
@vueuse/core 14.4.0 (MIT)
@vueuse/shared 14.4.0 (MIT)
amelia-booking-ui 0.0.585 (GPL-2.0-or-later)
libphonenumber-js 1.13.15 (MIT)
luxon 3.7.2 (MIT)
pinia 3.0.4 (MIT)
sortablejs 1.14.0 (MIT)
vue 3.5.43 (MIT)
vue-i18n 11.4.14 (MIT)
vue-router 5.4.0 (MIT)
vuedraggable 4.1.0 (MIT)
zod 4.6.6 (MIT)
```

## Files

Every file in this folder but this README:

```text
config/output-guard.mjs
package.json
packages/admin/package.json
packages/admin/src/App.vue
packages/admin/src/assets/fonts/icons/icomoon.ttf
packages/admin/src/assets/fonts/roboto/LICENSE.txt
packages/admin/src/assets/fonts/roboto/Roboto-Bold.woff
packages/admin/src/assets/fonts/roboto/Roboto-Bold.woff2
packages/admin/src/assets/fonts/roboto/Roboto-Medium.woff
packages/admin/src/assets/fonts/roboto/Roboto-Medium.woff2
packages/admin/src/assets/fonts/roboto/Roboto-Regular.woff
packages/admin/src/assets/fonts/roboto/Roboto-Regular.woff2
packages/admin/src/assets/images/empty-state/empty-state.svg
packages/admin/src/assets/scss/_brand.scss
packages/admin/src/assets/scss/abstracts/_all.scss
packages/admin/src/assets/scss/abstracts/_mixins.scss
packages/admin/src/assets/scss/abstracts/_variables.scss
packages/admin/src/assets/scss/main.scss
packages/admin/src/components/async-overlay/AsyncOverlayLoadError.vue
packages/admin/src/components/async-overlay/defineAsyncOverlay.ts
packages/admin/src/components/booking/bookingActionReason.ts
packages/admin/src/components/booking/BookingCreateDialog.vue
packages/admin/src/components/booking/BookingDrawer.vue
packages/admin/src/components/booking/bookingDrawerEvent.ts
packages/admin/src/components/booking/bookingExternalBlock.ts
packages/admin/src/components/booking/BookingExternalBlockDialog.vue
packages/admin/src/components/booking/BookingGuestFields.vue
packages/admin/src/components/booking/bookingHoldExpiry.ts
packages/admin/src/components/booking/bookingMenuVisibility.ts
packages/admin/src/components/booking/bookingOverdue.ts
packages/admin/src/components/booking/BookingOverdueDialog.vue
packages/admin/src/components/booking/settlement/bookingSettlementPresentation.ts
packages/admin/src/components/booking/settlement/BookingSettlementSummary.vue
packages/admin/src/components/booking/settlement/useBookingSettlementPreview.ts
packages/admin/src/components/booking/unassigned/CalendarUnassignedBookingRow.vue
packages/admin/src/components/booking/unassigned/CalendarUnassignedDialog.vue
packages/admin/src/components/booking/useBookingEntryAction.ts
packages/admin/src/components/context-menu/ContextMenu.vue
packages/admin/src/components/context-menu/ContextMenuActions.vue
packages/admin/src/components/context-menu/contextMenuAnchor.ts
packages/admin/src/components/delete-entity/ActionEntityDialog.vue
packages/admin/src/components/drawer/DrawerSection.vue
packages/admin/src/components/drawer/DrawerSectionSkeleton.vue
packages/admin/src/components/filter-button/FilterButton.vue
packages/admin/src/components/filter/DateRangeFilter.vue
packages/admin/src/components/form/FormSection.vue
packages/admin/src/components/form/slottedDsComponents.ts
packages/admin/src/components/gallery/GalleryPage.vue
packages/admin/src/components/GuestIdDocumentFields.vue
packages/admin/src/components/note/InlineEditableNote.vue
packages/admin/src/components/note/NoteQuickAdd.vue
packages/admin/src/components/note/NoteQuickPopover.vue
packages/admin/src/components/page/PageEditTableDialog.vue
packages/admin/src/components/page/PageEmptyState.vue
packages/admin/src/components/page/PageExportDialog.vue
packages/admin/src/components/page/PageHeader.vue
packages/admin/src/components/page/PageToolbar.vue
packages/admin/src/composables/useBookingClipboard.ts
packages/admin/src/composables/useBookingCreate.ts
packages/admin/src/composables/useBookingDrawer.ts
packages/admin/src/composables/useBookingGuestLookup.ts
packages/admin/src/composables/useCalendarAutoRefresh.ts
packages/admin/src/composables/useCalendarBookingPricePreview.ts
packages/admin/src/composables/useCalendarDateRange.ts
packages/admin/src/composables/useCalendarDateSelection.ts
packages/admin/src/composables/useCalendarEventInteraction.ts
packages/admin/src/composables/useCalendarFilters.ts
packages/admin/src/composables/useCalendarRoomOccupancy.ts
packages/admin/src/composables/useCalendarSearchNavigation.ts
packages/admin/src/composables/useCalendarTimelineRows.ts
packages/admin/src/composables/useDateRangeFilter.ts
packages/admin/src/composables/useDebouncedSearch.ts
packages/admin/src/composables/useDeferredMount.ts
packages/admin/src/composables/useDrawerContextMenu.ts
packages/admin/src/composables/useExternalBlockDialog.ts
packages/admin/src/composables/useFieldFeedback.ts
packages/admin/src/composables/usePropertyClock.ts
packages/admin/src/composables/useRadioGroupKeys.ts
packages/admin/src/composables/useRecordPaymentTransfers.ts
packages/admin/src/composables/useSettingsAccess.ts
packages/admin/src/composables/useWelcomeAiCard.ts
packages/admin/src/composables/useWelcomeAiLeaveGuard.ts
packages/admin/src/config/i18n.ts
packages/admin/src/constants/index.ts
packages/admin/src/constants/injections.ts
packages/admin/src/constants/links.ts
packages/admin/src/constants/pages.ts
packages/admin/src/extension.ts
packages/admin/src/layouts/manage-page/ManageLayoutStyle.vue
packages/admin/src/layouts/manage-page/ManagePageLayout.vue
packages/admin/src/layouts/view-page/ViewPageLayout.vue
packages/admin/src/main.ts
packages/admin/src/router/fallbackRoute.ts
packages/admin/src/router/index.ts
packages/admin/src/router/inPageAnchors.ts
packages/admin/src/router/legacyPricingRedirect.ts
packages/admin/src/router/legacyRestrictionsRedirect.ts
packages/admin/src/router/settingsRoutes.ts
packages/admin/src/router/welcomeRoutes.ts
packages/admin/src/stores/global/actionEntityStore.ts
packages/admin/src/stores/global/contextMenuStore.ts
packages/admin/src/stores/global/themeStore.ts
packages/admin/src/stores/global/toolbarStore.ts
packages/admin/src/stores/global/windowSettingsStore.ts
packages/admin/src/stores/index.ts
packages/admin/src/stores/pages/bookings/bookingStore.ts
packages/admin/src/stores/pages/calendar/calendarStore.ts
packages/admin/src/stores/pages/calendar/calendarUnassignedStore.ts
packages/admin/src/stores/pages/finance/transactionStore.ts
packages/admin/src/stores/pages/guests/guestManageStore.ts
packages/admin/src/stores/pages/guests/guestStore.ts
packages/admin/src/stores/pages/pricing/chargeManageStore.ts
packages/admin/src/stores/pages/pricing/chargeManageValidation.ts
packages/admin/src/stores/pages/pricing/chargeStore.ts
packages/admin/src/stores/pages/pricing/rateStore.ts
packages/admin/src/stores/pages/property/accommodationStore.ts
packages/admin/src/stores/pages/property/accommodationTypeManageStore.ts
packages/admin/src/stores/pages/property/accommodationTypeManageValidation.ts
packages/admin/src/stores/pages/property/accommodationTypeStore.ts
packages/admin/src/stores/pages/property/amenityStore.ts
packages/admin/src/stores/pages/settings/settingsPaymentsStore.ts
packages/admin/src/stores/pages/settings/settingsStore.ts
packages/admin/src/stores/pages/settings/settingsStoreHelpers.ts
packages/admin/src/stores/pages/welcome/welcomeAiStore.ts
packages/admin/src/stores/pages/welcome/welcomeManualStore.ts
packages/admin/src/types/context-menu/index.ts
packages/admin/src/types/gallery/index.ts
packages/admin/src/types/index.ts
packages/admin/src/types/welcome/index.ts
packages/admin/src/types/window-settings/index.ts
packages/admin/src/utils/global/copyTextWithFeedback.ts
packages/admin/src/utils/global/utilApiFieldErrors.ts
packages/admin/src/utils/global/utilChargeApplicability.ts
packages/admin/src/utils/global/utilCookie.ts
packages/admin/src/utils/global/utilCopy.ts
packages/admin/src/utils/global/utilCountry.ts
packages/admin/src/utils/global/utilDateFormatter.ts
packages/admin/src/utils/global/utilDateOfBirth.ts
packages/admin/src/utils/global/utilFocusInvalidField.ts
packages/admin/src/utils/global/utilFormTabErrors.ts
packages/admin/src/utils/global/utilMedia.ts
packages/admin/src/utils/global/utilName.ts
packages/admin/src/utils/global/utilPrice.ts
packages/admin/src/utils/global/utilReceivedDate.ts
packages/admin/src/utils/global/utilRedirect.ts
packages/admin/src/utils/global/utilResponsive.ts
packages/admin/src/utils/global/utilRoomSize.ts
packages/admin/src/utils/guestIdDocument.ts
packages/admin/src/utils/index.ts
packages/admin/src/utils/pages/welcome/utilWelcomeAi.ts
packages/admin/src/utils/pages/welcome/utilWelcomeCountry.ts
packages/admin/src/utils/pages/welcome/utilWelcomeForm.ts
packages/admin/src/utils/utilFonts.ts
packages/admin/src/views/bookings/_components/BookingDateFilter.vue
packages/admin/src/views/bookings/_components/BookingFilters.vue
packages/admin/src/views/bookings/_components/BookingListCell.vue
packages/admin/src/views/bookings/_components/BookingRowActions.vue
packages/admin/src/views/bookings/_components/BookingsGroupedTable.vue
packages/admin/src/views/bookings/_components/BookingsListMobile.vue
packages/admin/src/views/bookings/_components/BookingsTableTabletAndUp.vue
packages/admin/src/views/bookings/BookingCellSkeleton.vue
packages/admin/src/views/bookings/bookingListPresentation.ts
packages/admin/src/views/bookings/bookingRowActions.ts
packages/admin/src/views/bookings/BookingsPage.vue
packages/admin/src/views/bookings/useBookingDateFilter.ts
packages/admin/src/views/bookings/useBookingPresentation.ts
packages/admin/src/views/bookings/useBookings.ts
packages/admin/src/views/bookings/useBookingTabVisibility.ts
packages/admin/src/views/bookingStatusPresentation.ts
packages/admin/src/views/calendar/_calendarStatusBackgrounds.scss
packages/admin/src/views/calendar/_components/CalendarAttentionMenu.vue
packages/admin/src/views/calendar/_components/CalendarBlockDialog.vue
packages/admin/src/views/calendar/_components/CalendarBookingAdjustBalanceDialog.vue
packages/admin/src/views/calendar/_components/CalendarBookingBar.vue
packages/admin/src/views/calendar/_components/CalendarBookingDrawerActivity.vue
packages/admin/src/views/calendar/_components/CalendarBookingDrawerConflict.vue
packages/admin/src/views/calendar/_components/CalendarBookingDrawerExtras.vue
packages/admin/src/views/calendar/_components/CalendarBookingDrawerGuest.vue
packages/admin/src/views/calendar/_components/CalendarBookingDrawerNotes.vue
packages/admin/src/views/calendar/_components/CalendarBookingDrawerOverview.vue
packages/admin/src/views/calendar/_components/CalendarBookingDrawerPayment.vue
packages/admin/src/views/calendar/_components/CalendarBookingDrawerStay.vue
packages/admin/src/views/calendar/_components/CalendarBookingEditDialog.vue
packages/admin/src/views/calendar/_components/CalendarBookingNightlyRateBreakdown.vue
packages/admin/src/views/calendar/_components/CalendarBookingNotesFields.vue
packages/admin/src/views/calendar/_components/CalendarBookingOverflowActionDialog.vue
packages/admin/src/views/calendar/_components/CalendarBookingPriceBreakdown.vue
packages/admin/src/views/calendar/_components/CalendarBookingPriceSummary.vue
packages/admin/src/views/calendar/_components/CalendarBookingPricingFields.vue
packages/admin/src/views/calendar/_components/CalendarBookingRecordPaymentDialog.vue
packages/admin/src/views/calendar/_components/CalendarBookingRecordRefundDialog.vue
packages/admin/src/views/calendar/_components/CalendarBookingRoomSubtotal.vue
packages/admin/src/views/calendar/_components/CalendarBookingStayFields.vue
packages/admin/src/views/calendar/_components/CalendarBookingTransitionDialog.vue
packages/admin/src/views/calendar/_components/CalendarChangeComparison.vue
packages/admin/src/views/calendar/_components/CalendarChangePricing.vue
packages/admin/src/views/calendar/_components/CalendarChangeReviewContent.vue
packages/admin/src/views/calendar/_components/CalendarConflictCard.vue
packages/admin/src/views/calendar/_components/CalendarConflictsDialog.vue
packages/admin/src/views/calendar/_components/CalendarConflictStatus.vue
packages/admin/src/views/calendar/_components/CalendarCreateMenu.vue
packages/admin/src/views/calendar/_components/CalendarCreateMenuItem.vue
packages/admin/src/views/calendar/_components/CalendarDateNavigation.vue
packages/admin/src/views/calendar/_components/CalendarDateRangeActionBar.vue
packages/admin/src/views/calendar/_components/CalendarDateRangePicker.vue
packages/admin/src/views/calendar/_components/CalendarEventChangeDialog.vue
packages/admin/src/views/calendar/_components/CalendarEventDragOverlay.vue
packages/admin/src/views/calendar/_components/CalendarEventPreview.vue
packages/admin/src/views/calendar/_components/CalendarEventPreviewPopover.vue
packages/admin/src/views/calendar/_components/CalendarExternalBlockBar.vue
packages/admin/src/views/calendar/_components/CalendarExternalBlockDrawer.vue
packages/admin/src/views/calendar/_components/CalendarExternalBlockPreview.vue
packages/admin/src/views/calendar/_components/CalendarInteractionChip.vue
packages/admin/src/views/calendar/_components/CalendarLegend.vue
packages/admin/src/views/calendar/_components/CalendarPersonalSettingsDialog.vue
packages/admin/src/views/calendar/_components/CalendarRatePlanFilter.vue
packages/admin/src/views/calendar/_components/CalendarRoomStatusDrawer.vue
packages/admin/src/views/calendar/_components/CalendarRoomStatusDrawerConflict.vue
packages/admin/src/views/calendar/_components/CalendarRoomStatusDrawerNotes.vue
packages/admin/src/views/calendar/_components/CalendarRoomStatusDrawerOverview.vue
packages/admin/src/views/calendar/_components/CalendarRoomStatusEditDialog.vue
packages/admin/src/views/calendar/_components/CalendarRoomStatusOverflowActionDialog.vue
packages/admin/src/views/calendar/_components/CalendarRoomTimeline.vue
packages/admin/src/views/calendar/_components/CalendarRowWarningIcon.vue
packages/admin/src/views/calendar/_components/CalendarScaleSwitcher.vue
packages/admin/src/views/calendar/_components/CalendarServicePeriodBar.vue
packages/admin/src/views/calendar/_components/CalendarServicePeriodCreateDialog.vue
packages/admin/src/views/calendar/_components/CalendarSourceMark.vue
packages/admin/src/views/calendar/_components/CalendarStatusBadge.vue
packages/admin/src/views/calendar/_components/CalendarStatusFilter.vue
packages/admin/src/views/calendar/_components/CalendarSurface.vue
packages/admin/src/views/calendar/_components/CalendarTimelineGroupRow.vue
packages/admin/src/views/calendar/_components/CalendarTimelineHeader.vue
packages/admin/src/views/calendar/_components/CalendarTimelineLaneRow.vue
packages/admin/src/views/calendar/_components/CalendarTimelineRoomRow.vue
packages/admin/src/views/calendar/_components/CalendarTimelineSkeleton.vue
packages/admin/src/views/calendar/_components/CalendarToolbar.vue
packages/admin/src/views/calendar/_components/CalendarToolbarMoreMenu.vue
packages/admin/src/views/calendar/_components/CalendarUndoMessage.vue
packages/admin/src/views/calendar/_components/unassigned/CalendarUnassignedGhostSlot.vue
packages/admin/src/views/calendar/_components/unassigned/CalendarUnassignedPlacementBar.vue
packages/admin/src/views/calendar/calendarBaseRate.ts
packages/admin/src/views/calendar/calendarBookingActivity.ts
packages/admin/src/views/calendar/calendarBookingCoupon.ts
packages/admin/src/views/calendar/calendarBookingDrawerPricing.ts
packages/admin/src/views/calendar/calendarBookingEdit.ts
packages/admin/src/views/calendar/calendarBookingLosDiscount.ts
packages/admin/src/views/calendar/calendarBookingPricing.ts
packages/admin/src/views/calendar/calendarChangePricing.ts
packages/admin/src/views/calendar/calendarConflictReview.ts
packages/admin/src/views/calendar/calendarDate.ts
packages/admin/src/views/calendar/calendarEventInteraction.ts
packages/admin/src/views/calendar/calendarExternalBlock.ts
packages/admin/src/views/calendar/calendarExtraCaption.ts
packages/admin/src/views/calendar/calendarInteraction.ts
packages/admin/src/views/calendar/calendarNoticeLifetime.ts
packages/admin/src/views/calendar/CalendarPage.vue
packages/admin/src/views/calendar/calendarRenderedEvent.ts
packages/admin/src/views/calendar/calendarRoomStatusDrawer.ts
packages/admin/src/views/calendar/calendarSelection.ts
packages/admin/src/views/calendar/calendarTimeline.ts
packages/admin/src/views/calendar/calendarUnassigned.ts
packages/admin/src/views/calendar/dateRange.ts
packages/admin/src/views/dashboard/_components/DashboardBookingDateNavigation.vue
packages/admin/src/views/dashboard/_components/DashboardBookingList.vue
packages/admin/src/views/dashboard/_components/DashboardBookingPageNotice.vue
packages/admin/src/views/dashboard/_components/DashboardBookings.vue
packages/admin/src/views/dashboard/_components/DashboardDemoBanner.vue
packages/admin/src/views/dashboard/_components/DashboardMetrics.vue
packages/admin/src/views/dashboard/_components/DashboardMetricTile.vue
packages/admin/src/views/dashboard/_components/DashboardSectionCard.vue
packages/admin/src/views/dashboard/_components/DashboardSkeleton.vue
packages/admin/src/views/dashboard/dashboardBookings.ts
packages/admin/src/views/dashboard/dashboardBookingStatus.ts
packages/admin/src/views/dashboard/dashboardData.ts
packages/admin/src/views/dashboard/dashboardMetrics.ts
packages/admin/src/views/dashboard/DashboardPage.vue
packages/admin/src/views/dashboard/dashboardTypes.ts
packages/admin/src/views/dashboard/useDashboardClock.ts
packages/admin/src/views/dashboard/useDashboardData.ts
packages/admin/src/views/finance/_components/FinanceBookingDrawer.vue
packages/admin/src/views/finance/FinancePage.vue
packages/admin/src/views/finance/transactions/_components/FinanceTransactionActionDialog.vue
packages/admin/src/views/finance/transactions/_components/FinanceTransactionBookingPicker.vue
packages/admin/src/views/finance/transactions/_components/FinanceTransactionDrawer.vue
packages/admin/src/views/finance/transactions/_components/FinanceTransactionListMobile.vue
packages/admin/src/views/finance/transactions/_components/FinanceTransactionListTabletAndUp.vue
packages/admin/src/views/finance/transactions/_components/FinanceTransactionSummary.vue
packages/admin/src/views/finance/transactions/_components/FinanceTransactionUnverifiedNotice.vue
packages/admin/src/views/finance/transactions/FinanceTransactionsTab.vue
packages/admin/src/views/finance/transactions/transactionPresentation.ts
packages/admin/src/views/finance/transactions/transactionsSource.ts
packages/admin/src/views/finance/transactions/useTransactionFormat.ts
packages/admin/src/views/guests/_components/GuestsBookingDrawer.vue
packages/admin/src/views/guests/_components/GuestsDrawer.vue
packages/admin/src/views/guests/_components/GuestsDrawerBookingHistory.vue
packages/admin/src/views/guests/_components/GuestsDrawerInfo.vue
packages/admin/src/views/guests/_components/GuestsDrawerStats.vue
packages/admin/src/views/guests/_components/GuestsListMobile.vue
packages/admin/src/views/guests/_components/GuestsTableTabletAndUp.vue
packages/admin/src/views/guests/guest-manage/_components/GuestManageForm.vue
packages/admin/src/views/guests/guest-manage/_components/GuestManagePageMenu.vue
packages/admin/src/views/guests/guest-manage/GuestManagePage.vue
packages/admin/src/views/guests/guest-manage/sections/details/GuestManageDetails.vue
packages/admin/src/views/guests/GuestsPage.vue
packages/admin/src/views/pricing/_components/RateCalendarGrid.vue
packages/admin/src/views/pricing/_components/RateCalendarSkeleton.vue
packages/admin/src/views/pricing/_components/RateDerivedCalculation.vue
packages/admin/src/views/pricing/_components/RateEditorDialog.vue
packages/admin/src/views/pricing/_components/RateInlineEditor.vue
packages/admin/src/views/pricing/_components/RateMobileList.vue
packages/admin/src/views/pricing/_components/RateMoneyInput.vue
packages/admin/src/views/pricing/_components/RatePreviewSkeleton.vue
packages/admin/src/views/pricing/_components/RatePricePreview.vue
packages/admin/src/views/pricing/_components/RateRestoreDialog.vue
packages/admin/src/views/pricing/_components/RateRestrictionChange.vue
packages/admin/src/views/pricing/_components/RateRestrictionPreview.vue
packages/admin/src/views/pricing/_components/RateRestrictionsFields.vue
packages/admin/src/views/pricing/_components/RateSharedRestrictionGuidance.vue
packages/admin/src/views/pricing/_components/RateStayRuleFields.vue
packages/admin/src/views/pricing/_components/RateToolbar.vue
packages/admin/src/views/pricing/_components/RateViewDialog.vue
packages/admin/src/views/pricing/_rateCalendarGridLayout.scss
packages/admin/src/views/pricing/charge/_components/ChargeDrawer.vue
packages/admin/src/views/pricing/charge/_components/ChargeDrawerSummarySection.vue
packages/admin/src/views/pricing/charge/_components/chargeFormatters.ts
packages/admin/src/views/pricing/charge/_components/ChargePreviewDialog.vue
packages/admin/src/views/pricing/charge/_components/ChargePreviewPanel.vue
packages/admin/src/views/pricing/charge/_components/ChargeReorderDialog.vue
packages/admin/src/views/pricing/charge/_components/PricingChargeListMobile.vue
packages/admin/src/views/pricing/charge/_components/PricingChargeListTabletAndUp.vue
packages/admin/src/views/pricing/charge/charge-manage/_components/ChargeManagePageMenu.vue
packages/admin/src/views/pricing/charge/charge-manage/ChargeManagePage.vue
packages/admin/src/views/pricing/charge/charge-manage/sections/ChargeManageApplicability.vue
packages/admin/src/views/pricing/charge/charge-manage/sections/ChargeManageCalculation.vue
packages/admin/src/views/pricing/charge/charge-manage/sections/ChargeManageDetails.vue
packages/admin/src/views/pricing/charge/PricingChargeTab.vue
packages/admin/src/views/pricing/plans/ratePlanAccommodationTypes.ts
packages/admin/src/views/pricing/plans/RatePlanActions.vue
packages/admin/src/views/pricing/plans/RatePlanAmount.vue
packages/admin/src/views/pricing/plans/RatePlanBasePrices.vue
packages/admin/src/views/pricing/plans/RatePlanBooking.vue
packages/admin/src/views/pricing/plans/RatePlanDerivedRule.vue
packages/admin/src/views/pricing/plans/RatePlanDetailRow.vue
packages/admin/src/views/pricing/plans/RatePlanDrawer.vue
packages/admin/src/views/pricing/plans/RatePlanDrawerSection.vue
packages/admin/src/views/pricing/plans/RatePlanGeneral.vue
packages/admin/src/views/pricing/plans/RatePlanManageMenu.vue
packages/admin/src/views/pricing/plans/RatePlanManagePage.vue
packages/admin/src/views/pricing/plans/RatePlanNightlyPricesSkeleton.vue
packages/admin/src/views/pricing/plans/ratePlanPolicy.ts
packages/admin/src/views/pricing/plans/RatePlanPolicyOption.vue
packages/admin/src/views/pricing/plans/RatePlanPolicySelect.vue
packages/admin/src/views/pricing/plans/RatePlanPolicyTerms.vue
packages/admin/src/views/pricing/plans/RatePlanPriceComparison.vue
packages/admin/src/views/pricing/plans/RatePlanPriceSkeleton.vue
packages/admin/src/views/pricing/plans/ratePlans.ts
packages/admin/src/views/pricing/plans/ratePlanSave.ts
packages/admin/src/views/pricing/plans/RatePlansTab.vue
packages/admin/src/views/pricing/plans/RatePlanTree.vue
packages/admin/src/views/pricing/plans/ratePlanValidation.ts
packages/admin/src/views/pricing/plans/ratePlanWeekdayAdjustment.ts
packages/admin/src/views/pricing/plans/ratePlanWeekdayExample.ts
packages/admin/src/views/pricing/plans/useRatePlanDraftPreview.ts
packages/admin/src/views/pricing/plans/useRatePlanForm.ts
packages/admin/src/views/pricing/plans/useRatePlans.ts
packages/admin/src/views/pricing/policies/bookingPolicies.ts
packages/admin/src/views/pricing/policies/BookingPoliciesList.vue
packages/admin/src/views/pricing/policies/BookingPoliciesTab.vue
packages/admin/src/views/pricing/policies/BookingPolicyActionDialog.vue
packages/admin/src/views/pricing/policies/BookingPolicyActions.vue
packages/admin/src/views/pricing/policies/BookingPolicyCancellationSection.vue
packages/admin/src/views/pricing/policies/bookingPolicyDetails.ts
packages/admin/src/views/pricing/policies/BookingPolicyDrawer.vue
packages/admin/src/views/pricing/policies/BookingPolicyDrawerRules.vue
packages/admin/src/views/pricing/policies/BookingPolicyField.vue
packages/admin/src/views/pricing/policies/BookingPolicyManagePage.vue
packages/admin/src/views/pricing/policies/BookingPolicyManageSkeleton.vue
packages/admin/src/views/pricing/policies/BookingPolicyMenu.vue
packages/admin/src/views/pricing/policies/BookingPolicyPaymentSection.vue
packages/admin/src/views/pricing/policies/BookingPolicyPlanDrawer.vue
packages/admin/src/views/pricing/policies/BookingPolicyRatePlans.vue
packages/admin/src/views/pricing/policies/BookingPolicyRefundPreview.vue
packages/admin/src/views/pricing/policies/BookingPolicyRuleList.vue
packages/admin/src/views/pricing/policies/bookingPolicySummary.ts
packages/admin/src/views/pricing/policies/BookingPolicyTerm.vue
packages/admin/src/views/pricing/policies/useBookingPolicies.ts
packages/admin/src/views/pricing/policies/useBookingPolicyForm.ts
packages/admin/src/views/pricing/policies/useBookingPolicyPreview.ts
packages/admin/src/views/pricing/policies/useBookingPolicyRuleOrder.ts
packages/admin/src/views/pricing/PricingPage.vue
packages/admin/src/views/pricing/rateCalendar.ts
packages/admin/src/views/pricing/rateCalendarPresentation.ts
packages/admin/src/views/pricing/rateCalendarRoute.ts
packages/admin/src/views/pricing/RateCalendarTab.vue
packages/admin/src/views/pricing/rateEditorValidation.ts
packages/admin/src/views/pricing/ratePricePreview.ts
packages/admin/src/views/pricing/rateRestrictionGuidance.ts
packages/admin/src/views/pricing/rateRestrictionLines.ts
packages/admin/src/views/pricing/rateRestrictionPreview.ts
packages/admin/src/views/pricing/usePricingEditor.ts
packages/admin/src/views/pricing/useRateDerivedReference.ts
packages/admin/src/views/pricing/useRateEditNavigation.ts
packages/admin/src/views/property/accommodation-types/_components/AccommodationTypeDrawer.vue
packages/admin/src/views/property/accommodation-types/_components/accommodationTypeFormatters.ts
packages/admin/src/views/property/accommodation-types/_components/AccommodationTypeListMobile.vue
packages/admin/src/views/property/accommodation-types/_components/AccommodationTypeListTabletAndUp.vue
packages/admin/src/views/property/accommodation-types/_components/AccommodationTypeReorderDialog.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/_components/AccommodationTypeManageForm.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/_components/AccommodationTypeManagePageMenu.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/AccommodationTypeManagePage.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/sections/amenities/_components/AccommodationTypeAmenitiesCopyDialog.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/sections/amenities/_components/AccommodationTypeAmenityCategory.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/sections/amenities/AccommodationTypeManageAmenities.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/sections/amenities/useAccommodationTypeAmenitiesCatalog.ts
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/sections/configuration/AccommodationTypeManageConfiguration.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/sections/details/AccommodationTypeManageDetails.vue
packages/admin/src/views/property/accommodation-types/accommodation-type-manage/sections/photos/AccommodationTypeManagePhotos.vue
packages/admin/src/views/property/accommodation-types/AccommodationTypesTab.vue
packages/admin/src/views/property/accommodations/_components/AccommodationAddDialog.vue
packages/admin/src/views/property/accommodations/_components/AccommodationDeleteDialog.vue
packages/admin/src/views/property/accommodations/_components/AccommodationEditDialog.vue
packages/admin/src/views/property/accommodations/_components/AccommodationRowMenu.vue
packages/admin/src/views/property/accommodations/_components/AccommodationServiceChip.vue
packages/admin/src/views/property/accommodations/_components/AccommodationsFilters.vue
packages/admin/src/views/property/accommodations/_components/AccommodationsGroupedTable.vue
packages/admin/src/views/property/accommodations/_components/AccommodationsListMobile.vue
packages/admin/src/views/property/accommodations/_components/AccommodationStatusFields.vue
packages/admin/src/views/property/accommodations/_components/AccommodationTableCell.vue
packages/admin/src/views/property/accommodations/accommodationPresentation.ts
packages/admin/src/views/property/accommodations/AccommodationsTab.vue
packages/admin/src/views/property/accommodations/useAccommodationActions.ts
packages/admin/src/views/property/accommodations/useAccommodationGroupLabels.ts
packages/admin/src/views/property/amenities/_components/AmenitiesFilters.vue
packages/admin/src/views/property/amenities/_components/AmenitiesListMobile.vue
packages/admin/src/views/property/amenities/_components/AmenitiesTable.vue
packages/admin/src/views/property/amenities/_components/AmenityFormDialog.vue
packages/admin/src/views/property/amenities/_composables/useAmenityPresentation.ts
packages/admin/src/views/property/amenities/AmenitiesTab.vue
packages/admin/src/views/property/general/_components/PropertyAddress.vue
packages/admin/src/views/property/general/_components/PropertyContact.vue
packages/admin/src/views/property/general/_components/PropertyGeneralSkeleton.vue
packages/admin/src/views/property/general/_components/PropertyGuestRegistration.vue
packages/admin/src/views/property/general/_components/PropertyIdentity.vue
packages/admin/src/views/property/general/_components/PropertyLocalization.vue
packages/admin/src/views/property/general/_components/PropertyLogo.vue
packages/admin/src/views/property/general/_components/PropertyStayRules.vue
packages/admin/src/views/property/general/propertyGeneralForm.ts
packages/admin/src/views/property/general/PropertyGeneralTab.vue
packages/admin/src/views/property/general/usePropertyGeneral.ts
packages/admin/src/views/property/general/usePropertyGeneralNavigation.ts
packages/admin/src/views/property/PropertyPage.vue
packages/admin/src/views/settings/_components/SettingsCard.vue
packages/admin/src/views/settings/_components/SettingsMenu.vue
packages/admin/src/views/settings/_components/SettingsSkeleton.vue
packages/admin/src/views/settings/_components/SettingsTasksTable.vue
packages/admin/src/views/settings/_components/settingsTaskTime.ts
packages/admin/src/views/settings/sections/advanced/SettingsAdvanced.vue
packages/admin/src/views/settings/sections/general/SettingsGeneral.vue
packages/admin/src/views/settings/sections/notifications/SettingsNotifications.vue
packages/admin/src/views/settings/sections/payments/_components/PaymentsBankTransferCard.vue
packages/admin/src/views/settings/sections/payments/_components/PaymentsBookingNote.vue
packages/admin/src/views/settings/sections/payments/_components/PaymentsConnectRow.vue
packages/admin/src/views/settings/sections/payments/_components/PaymentsSquareCard.vue
packages/admin/src/views/settings/sections/payments/connectReturn.ts
packages/admin/src/views/settings/sections/payments/SettingsPayments.vue
packages/admin/src/views/settings/SettingsPage.vue
packages/admin/src/views/settings/settingsSections.ts
packages/admin/src/views/settings/useSettingsSectionState.ts
packages/admin/src/views/welcome/_components/WelcomeBookingPageCard.vue
packages/admin/src/views/welcome/_components/WelcomeCard.vue
packages/admin/src/views/welcome/_components/WelcomePaymentsNote.vue
packages/admin/src/views/welcome/_components/welcomeSetupReceipt.ts
packages/admin/src/views/welcome/_components/WelcomeSetupReceipt.vue
packages/admin/src/views/welcome/_components/WelcomeUsageTracking.vue
packages/admin/src/views/welcome/ai/_components/cards/welcomeAiCardMap.ts
packages/admin/src/views/welcome/ai/_components/cards/welcomeAiCardPolicies.ts
packages/admin/src/views/welcome/ai/_components/cards/WelcomeAiCardPolicies.vue
packages/admin/src/views/welcome/ai/_components/cards/welcomeAiCardPrices.ts
packages/admin/src/views/welcome/ai/_components/cards/WelcomeAiCardPrices.vue
packages/admin/src/views/welcome/ai/_components/cards/welcomeAiCardProperty.ts
packages/admin/src/views/welcome/ai/_components/cards/WelcomeAiCardProperty.vue
packages/admin/src/views/welcome/ai/_components/cards/welcomeAiCardRoomTypes.ts
packages/admin/src/views/welcome/ai/_components/cards/WelcomeAiCardRoomTypes.vue
packages/admin/src/views/welcome/ai/_components/cards/welcomeAiCardTaxes.ts
packages/admin/src/views/welcome/ai/_components/cards/WelcomeAiCardTaxes.vue
packages/admin/src/views/welcome/ai/_components/cards/WelcomeAiFieldError.vue
packages/admin/src/views/welcome/ai/_components/cards/welcomeAiStepper.ts
packages/admin/src/views/welcome/ai/_components/WelcomeAiChat.vue
packages/admin/src/views/welcome/ai/_components/WelcomeAiConsent.vue
packages/admin/src/views/welcome/ai/_components/WelcomeAiDone.vue
packages/admin/src/views/welcome/ai/_components/welcomeAiFocus.ts
packages/admin/src/views/welcome/ai/_components/WelcomeAiPanel.vue
packages/admin/src/views/welcome/ai/_components/welcomeAiPanelScroll.ts
packages/admin/src/views/welcome/ai/_components/WelcomeAiReview.vue
packages/admin/src/views/welcome/ai/_components/welcomeAiReviewExtras.ts
packages/admin/src/views/welcome/ai/_components/WelcomeAiStepCard.vue
packages/admin/src/views/welcome/ai/_components/welcomeAiTranscript.ts
packages/admin/src/views/welcome/ai/WelcomeAiSetup.vue
packages/admin/src/views/welcome/manual/_components/WelcomeSteps.vue
packages/admin/src/views/welcome/manual/steps/StepBookingPage.vue
packages/admin/src/views/welcome/manual/steps/StepPolicy.vue
packages/admin/src/views/welcome/manual/steps/StepPrices.vue
packages/admin/src/views/welcome/manual/steps/StepProperty.vue
packages/admin/src/views/welcome/manual/steps/StepRooms.vue
packages/admin/src/views/welcome/manual/steps/StepWelcome.vue
packages/admin/src/views/welcome/manual/welcomeManualDraft.ts
packages/admin/src/views/welcome/manual/welcomeManualForm.ts
packages/admin/src/views/welcome/manual/welcomeManualFromAi.ts
packages/admin/src/views/welcome/manual/WelcomeManualSetup.vue
packages/admin/src/views/welcome/manual/welcomeManualSteps.ts
packages/admin/src/views/welcome/WelcomeChoice.vue
packages/admin/src/views/welcome/WelcomePage.vue
packages/admin/tsconfig.json
packages/admin/vite.config.shared.ts
packages/admin/vite.config.ts
packages/blocks/build.mjs
packages/blocks/package.json
packages/blocks/src/booking/accommodation-edit.tsx
packages/blocks/src/booking/api.ts
packages/blocks/src/booking/config.ts
packages/blocks/src/booking/duplicate-guard.ts
packages/blocks/src/booking/edit.tsx
packages/blocks/src/booking/editor.scss
packages/blocks/src/booking/icon.tsx
packages/blocks/src/booking/index.ts
packages/blocks/src/booking/options.ts
packages/blocks/src/booking/transforms.ts
packages/blocks/src/booking/types.ts
packages/blocks/src/divi/attributes.ts
packages/blocks/src/divi/edit.tsx
packages/blocks/src/divi/editor.scss
packages/blocks/src/divi/icon.tsx
packages/blocks/src/divi/index.ts
packages/blocks/src/divi/placeholder.ts
packages/blocks/src/divi/preview-api.ts
packages/blocks/src/divi/react-bridge.ts
packages/blocks/src/divi/settings.tsx
packages/blocks/src/divi/styles.tsx
packages/blocks/src/divi/types.ts
packages/blocks/src/elementor/_icon.scss
packages/blocks/src/elementor/editor.scss
packages/blocks/src/elementor/index.ts
packages/blocks/src/elementor/panel.ts
packages/blocks/src/elementor/preview.scss
packages/blocks/src/jsx/jsx-runtime.ts
packages/blocks/tsconfig.json
packages/booking/package.json
packages/booking/src/api/publicClient.ts
packages/booking/src/api/types.ts
packages/booking/src/checkout/contract.ts
packages/booking/src/checkout/idempotencyKey.ts
packages/booking/src/confirmation/poll.ts
packages/booking/src/confirmation/token.ts
packages/booking/src/form/announcer.ts
packages/booking/src/form/calendar/availability.ts
packages/booking/src/form/calendar/dates.ts
packages/booking/src/form/calendar/keyboard.ts
packages/booking/src/form/calendar/model.ts
packages/booking/src/form/confirmation-flow.ts
packages/booking/src/form/confirmation.ts
packages/booking/src/form/details-model.ts
packages/booking/src/form/details-types.ts
packages/booking/src/form/details.ts
packages/booking/src/form/dialog.ts
packages/booking/src/form/errors.ts
packages/booking/src/form/flow.ts
packages/booking/src/form/format.ts
packages/booking/src/form/history.ts
packages/booking/src/form/hold.ts
packages/booking/src/form/ics.ts
packages/booking/src/form/labels.ts
packages/booking/src/form/los.ts
packages/booking/src/form/page-types.ts
packages/booking/src/form/page.ts
packages/booking/src/form/pay-notice.ts
packages/booking/src/form/persist.ts
packages/booking/src/form/phone-data.ts
packages/booking/src/form/phone.ts
packages/booking/src/form/phoneLib.ts
packages/booking/src/form/quote.ts
packages/booking/src/form/room-types.ts
packages/booking/src/form/room.ts
packages/booking/src/form/search-types.ts
packages/booking/src/form/search.ts
packages/booking/src/form/state.ts
packages/booking/src/form/store.ts
packages/booking/src/form/sync.ts
packages/booking/src/format/money.ts
packages/booking/src/index.ts
packages/booking/src/log.ts
packages/booking/src/payment/amount.ts
packages/booking/src/payment/confirmRetry.ts
packages/booking/src/payment/controller.ts
packages/booking/src/payment/format.ts
packages/booking/src/payment/gateways/registry.ts
packages/booking/src/payment/gateways/square.ts
packages/booking/src/payment/gateways/types.ts
packages/booking/src/payment/labels.ts
packages/booking/src/payment/redirect.ts
packages/booking/src/payment/return-params.ts
packages/booking/src/payment/state.ts
packages/booking/src/payment/store.ts
packages/booking/src/storage/site.ts
packages/booking/src/styles/_details.scss
packages/booking/src/styles/_rate-price.scss
packages/booking/src/styles/_room-page.scss
packages/booking/src/styles/_room.scss
packages/booking/src/styles/components/_confirmation.scss
packages/booking/src/styles/results.scss
packages/booking/src/styles/search-theme.scss
packages/booking/src/styles/search.scss
packages/booking/src/styles/style.scss
packages/booking/src/styles/text.scss
packages/booking/src/styles/theme.scss
packages/booking/src/styles/tokens.scss
packages/booking/tsconfig.json
packages/booking/vite.config.shared.ts
packages/booking/vite.config.ts
packages/shared/package.json
packages/shared/src/api/accommodation-types/index.ts
packages/shared/src/api/accommodations/index.ts
packages/shared/src/api/ai-setup/index.ts
packages/shared/src/api/amenities/index.ts
packages/shared/src/api/apiError.ts
packages/shared/src/api/availability-blocks.ts
packages/shared/src/api/booking-assignment/index.ts
packages/shared/src/api/booking-policies/index.ts
packages/shared/src/api/booking-settlement/index.ts
packages/shared/src/api/bookings/index.ts
packages/shared/src/api/calendar-actions/index.ts
packages/shared/src/api/calendar-booking-drawer/adjust-balance.ts
packages/shared/src/api/calendar-booking-drawer/index.ts
packages/shared/src/api/calendar-booking-drawer/record-payment.ts
packages/shared/src/api/calendar-booking-drawer/record-refund.ts
packages/shared/src/api/calendar-preferences/index.ts
packages/shared/src/api/calendar/index.ts
packages/shared/src/api/charges/index.ts
packages/shared/src/api/client.ts
packages/shared/src/api/guests/index.ts
packages/shared/src/api/pagination.ts
packages/shared/src/api/payment-settings/index.ts
packages/shared/src/api/pricing/index.ts
packages/shared/src/api/properties/index.ts
packages/shared/src/api/rate-plans/index.ts
packages/shared/src/api/settings/index.ts
packages/shared/src/api/setup/index.ts
packages/shared/src/api/transactions/index.ts
packages/shared/src/api/validation.ts
packages/shared/src/constants/property.ts
packages/shared/src/csv.ts
packages/shared/src/index.ts
packages/shared/src/price-format.ts
packages/shared/src/schemas/accommodation-types.ts
packages/shared/src/schemas/accommodations.ts
packages/shared/src/schemas/ai-setup.ts
packages/shared/src/schemas/amenities.ts
packages/shared/src/schemas/api.ts
packages/shared/src/schemas/booking-assignment.ts
packages/shared/src/schemas/booking-coupon.ts
packages/shared/src/schemas/booking-extras.ts
packages/shared/src/schemas/booking-settlement.ts
packages/shared/src/schemas/bookings.ts
packages/shared/src/schemas/calendar-actions.ts
packages/shared/src/schemas/calendar-booking-drawer.ts
packages/shared/src/schemas/calendar-preferences.ts
packages/shared/src/schemas/calendar.ts
packages/shared/src/schemas/charges.ts
packages/shared/src/schemas/guests.ts
packages/shared/src/schemas/ical-connections.ts
packages/shared/src/schemas/index.ts
packages/shared/src/schemas/los-discount.ts
packages/shared/src/schemas/pricing.ts
packages/shared/src/schemas/properties.ts
packages/shared/src/schemas/transactions.ts
packages/shared/src/types/accommodation-types.ts
packages/shared/src/types/accommodations.ts
packages/shared/src/types/ai-setup.ts
packages/shared/src/types/amenities.ts
packages/shared/src/types/booking-assignment.ts
packages/shared/src/types/booking-settlement.ts
packages/shared/src/types/bookings.ts
packages/shared/src/types/calendar-actions.ts
packages/shared/src/types/calendar-booking-drawer.ts
packages/shared/src/types/calendar-preferences.ts
packages/shared/src/types/calendar.ts
packages/shared/src/types/charges.ts
packages/shared/src/types/config.ts
packages/shared/src/types/guests.ts
packages/shared/src/types/ical-connections.ts
packages/shared/src/types/index.ts
packages/shared/src/types/pricing.ts
packages/shared/src/types/properties.ts
packages/shared/src/types/transactions.ts
packages/shared/tsconfig.json
pnpm-lock.yaml
pnpm-workspace.yaml
public/img/amelia-logo-header.svg
src/Infrastructure/WP/Block/Accommodation/block.json
src/Infrastructure/WP/Block/Booking/block.json
src/Infrastructure/WP/Divi/Accommodation/module.json
src/Infrastructure/WP/Divi/Booking/module.json
```

## Left out

Imported by the files above for their types only, so the build never reads them.

```text
(none)
```
