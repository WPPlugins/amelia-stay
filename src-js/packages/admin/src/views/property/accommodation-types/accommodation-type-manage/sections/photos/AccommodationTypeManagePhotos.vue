<template>
  <!-- Accommodation Type Manage Photos -->
  <GalleryPage
    :is-loading-fetch="isLoadingFetch"
    :gallery-pictures="form.photos"
    :upload-title="t('property.accommodationTypes.manage.photos.clickToUpload')"
    :upload-requirements="t('property.accommodationTypes.manage.photos.requirements')"
    :upload-button-label="t('property.accommodationTypes.manage.photos.upload')"
    :search-placeholder="t('property.accommodationTypes.manage.photos.search')"
    :move-up-label="t('property.accommodationTypes.manage.photos.moveUp')"
    :move-down-label="t('property.accommodationTypes.manage.photos.moveDown')"
    :error="errors.photos"
    @update:gallery-pictures="accommodationTypeManageStore.setGalleryPictures"
  />
  <!-- /Accommodation Type Manage Photos -->
</template>

<script setup lang="ts">
import { useAccommodationTypeManageStore } from '@admin/stores/pages/property/accommodationTypeManageStore'

const { t } = useI18n()
const accommodationTypeManageStore = useAccommodationTypeManageStore()
const { errors, form, isLoadingFetch } = storeToRefs(accommodationTypeManageStore)
</script>
