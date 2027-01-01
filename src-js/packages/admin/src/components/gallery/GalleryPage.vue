<template>
  <!-- Skeleton Loader -->
  <div v-if="props.isLoadingFetch" class="amst-gallery__main">
    <AmSkeleton class="amst-gallery__main-form am-gap-24">
      <template #template>
        <AmSkeletonItem v-for="item in 3" :key="item" class="amst-gallery__skeleton-item" />
        <AmSkeletonItem class="amst-gallery__skeleton-item amst-gallery__skeleton-item-full" />
      </template>
    </AmSkeleton>
  </div>
  <!-- /Skeleton Loader -->

  <!-- Main -->
  <div v-else class="amst-gallery__main">
    <AmForm class="amst-gallery__main-form am-flex am-flex-direction-column am-gap-24">
      <!-- Toolbar -->
      <div class="amst-gallery__toolbar am-flex am-gap-8 am-align-items-center">
        <AmSearch
          v-model="search"
          :placeholder="props.searchPlaceholder"
          :should-collapse-on-mobile="false"
        />
        <AmButtonAction icon-start="plus" @click="uploadImage">
          {{ props.uploadButtonLabel }}
        </AmButtonAction>
      </div>
      <!-- /Toolbar -->

      <!-- Gallery -->
      <div class="amst-gallery">
        <Draggable
          v-model="localGalleryPictures"
          class="amst-gallery__items am-width-100"
          :animation="150"
          :disabled="isDraggingDisabled"
          handle=".amst-gallery__item-drag"
          item-key="attachmentId"
        >
          <template #header>
            <AmUploadItem
              class="amst-gallery__item"
              :class="{ 'amst-gallery__item-empty': localGalleryPictures.length === 0 }"
              :title="props.uploadTitle"
              :upload-requirements="props.uploadRequirements"
              @click="uploadImage"
            />
          </template>
          <template #item="{ element }">
            <div class="amst-gallery__item amst-gallery__item-tint">
              <img :src="element.imageUrl || element.thumbnailUrl" :alt="element.alt || ''" />
              <AmButtonAction
                class="amst-gallery__item-delete"
                icon-start="trash-bin"
                priority="secondary"
                type="fill"
                size="s"
                @click="removePicture(element.attachmentId)"
              />
              <div class="amst-gallery__item-reorder am-flex am-gap-4">
                <AmButtonAction
                  class="amst-gallery__item-reorder-button"
                  priority="secondary"
                  type="fill"
                  size="s"
                  :disabled="isMoveUpDisabled(element.attachmentId)"
                  @click="movePicture(element.attachmentId, -1)"
                >
                  {{ props.moveUpLabel }}
                </AmButtonAction>
                <AmButtonAction
                  class="amst-gallery__item-reorder-button"
                  priority="secondary"
                  type="fill"
                  size="s"
                  :disabled="isMoveDownDisabled(element.attachmentId)"
                  @click="movePicture(element.attachmentId, 1)"
                >
                  {{ props.moveDownLabel }}
                </AmButtonAction>
              </div>
              <p class="amst-gallery__item-name medium-14">
                {{ element.filename }}
              </p>
              <AmIcon class="amst-gallery__item-drag" name="drag" color="var(--primitive-white)" />
            </div>
          </template>
        </Draggable>
      </div>
      <!-- /Gallery -->

      <!-- Error -->
      <span
        v-if="props.error"
        class="amst-gallery__error is-error regular-12"
        role="alert"
        tabindex="-1"
      >
        {{ props.error }}
      </span>
      <!-- /Error -->
    </AmForm>
  </div>
  <!-- /Main -->
</template>

<script setup lang="ts">
import Draggable from 'vuedraggable'
import utilMedia from '@admin/utils/global/utilMedia'
import type { GalleryPicture } from '@admin/types/gallery'

interface Props {
  isLoadingFetch?: boolean
  galleryPictures: GalleryPicture[]
  uploadTitle: string
  uploadRequirements: string
  uploadButtonLabel: string
  searchPlaceholder: string
  moveUpLabel: string
  moveDownLabel: string
  error?: string
}

const props = withDefaults(defineProps<Props>(), {
  isLoadingFetch: false,
  error: '',
})

const emit = defineEmits<{
  'update:galleryPictures': [value: GalleryPicture[]]
}>()

const { openMediaModal } = utilMedia()

const search = shallowRef('')

const sortedGalleryPictures = computed(() =>
  [...props.galleryPictures].sort((first, second) => first.position - second.position),
)

const filteredGalleryPictures = computed(() => {
  const searchTerm = search.value.trim().toLowerCase()

  if (!searchTerm) {
    return sortedGalleryPictures.value
  }

  return sortedGalleryPictures.value.filter((picture) =>
    picture.filename.toLowerCase().includes(searchTerm),
  )
})

const isDraggingDisabled = computed(() => Boolean(search.value.trim()))

const localGalleryPictures = computed({
  get() {
    return filteredGalleryPictures.value
  },
  set(value: GalleryPicture[]) {
    if (isDraggingDisabled.value) {
      return
    }

    emitReorderedPictures(value)
  },
})

const emitReorderedPictures = (pictures: GalleryPicture[]) => {
  emit(
    'update:galleryPictures',
    pictures.map((picture, index) => ({
      ...picture,
      position: index + 1,
    })),
  )
}

const filenameFromUrl = (url: string): string => {
  const [path] = url.split('?')
  const filename = path.substring(path.lastIndexOf('/') + 1)

  return filename || url
}

const attachmentFilename = (attachment: WpMediaAttachment): string =>
  attachment.filename || attachment.title || filenameFromUrl(attachment.url)

const nextPosition = (pictures: GalleryPicture[]): number =>
  pictures.length ? Math.max(...pictures.map((picture) => picture.position)) + 1 : 1

const createGalleryPicture = (attachment: WpMediaAttachment, position: number): GalleryPicture => ({
  attachmentId: attachment.id,
  imageUrl: attachment.url,
  thumbnailUrl: attachment.sizes?.thumbnail?.url ?? attachment.url,
  filename: attachmentFilename(attachment),
  position,
  caption: attachment.caption?.trim() || null,
  alt: attachment.alt ?? '',
})

const uploadImage = () => {
  openMediaModal((attachments) => {
    const currentPictures = sortedGalleryPictures.value
    const usedAttachmentIds = new Set(currentPictures.map((picture) => picture.attachmentId))
    const newPictures: GalleryPicture[] = []
    let position = nextPosition(currentPictures)

    attachments.forEach((attachment) => {
      if (!attachment.id || !attachment.url || usedAttachmentIds.has(attachment.id)) {
        return
      }

      usedAttachmentIds.add(attachment.id)
      newPictures.push(createGalleryPicture(attachment, position))
      position += 1
    })

    if (!newPictures.length) {
      return
    }

    emit('update:galleryPictures', [...currentPictures, ...newPictures])
  })
}

const removePicture = (attachmentId: number) => {
  emitReorderedPictures(
    sortedGalleryPictures.value.filter((picture) => picture.attachmentId !== attachmentId),
  )
}

const pictureIndex = (attachmentId: number): number =>
  sortedGalleryPictures.value.findIndex((picture) => picture.attachmentId === attachmentId)

const isMoveUpDisabled = (attachmentId: number): boolean =>
  isDraggingDisabled.value || pictureIndex(attachmentId) <= 0

const isMoveDownDisabled = (attachmentId: number): boolean => {
  const index = pictureIndex(attachmentId)

  return isDraggingDisabled.value || index === -1 || index >= sortedGalleryPictures.value.length - 1
}

const movePicture = (attachmentId: number, direction: -1 | 1) => {
  const currentIndex = pictureIndex(attachmentId)
  const nextIndex = currentIndex + direction

  if (currentIndex === -1 || nextIndex < 0 || nextIndex >= sortedGalleryPictures.value.length) {
    return
  }

  const nextPictures = [...sortedGalleryPictures.value]
  const [picture] = nextPictures.splice(currentIndex, 1)
  nextPictures.splice(nextIndex, 0, picture)
  emitReorderedPictures(nextPictures)
}
</script>

<style scoped lang="scss">
.amst-gallery {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;

  // Main
  &__main {
    width: 100%;
  }

  &__main-form {
    width: 100%;
  }

  // Toolbar
  &__toolbar {
    width: 100%;
  }

  // Skeleton
  &__skeleton-item {
    height: 40px;
  }

  &__skeleton-item-full {
    height: 160px;
  }

  // Items
  &__items {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;

    // Tablet
    @include tablet-and-up {
      grid-template-columns: repeat(2, 1fr);
    }

    // Desktop
    @include desktop-large {
      grid-template-columns: repeat(3, 1fr);
    }
  }

  // Item
  &__item {
    width: 100%;
    height: 180px;
    padding: 0;

    // Tablet
    @include tablet-and-up {
      height: 157px;
    }

    // Desktop
    @include desktop-small-and-up {
      height: 200px;
    }
  }

  // Empty
  &__item-empty {
    grid-column: 1 / -1;
  }

  // Tint
  &__item-tint {
    position: relative;
    overflow: hidden;
    border: 1px solid var(--map-base-danube-stroke--2);
    border-radius: 8px;
    background-position: center;
    background-size: cover;

    // Before
    &::before {
      position: absolute;
      inset: 0;
      z-index: 1;
      content: '';
      background: transparent;
      border-radius: 8px;
    }

    // Hover
    &:hover {
      &::before {
        background: linear-gradient(
          180deg,
          rgba(7, 14, 22, 0.4) 0%,
          rgba(7, 14, 22, 0.04) 30.8%,
          rgba(7, 14, 22, 0) 50.1%,
          rgba(7, 14, 22, 0.04) 66.65%,
          rgba(7, 14, 22, 0.4) 99.91%
        );
      }

      .amst-gallery__item-delete {
        display: inline-flex;
      }

      .amst-gallery__item-name,
      .amst-gallery__item-drag {
        display: block;
      }
    }

    // Tablet & Down
    @include tablet-and-down {
      &::before {
        background: linear-gradient(
          180deg,
          rgba(7, 14, 22, 0.4) 0%,
          rgba(7, 14, 22, 0.04) 30.8%,
          rgba(7, 14, 22, 0) 50.1%,
          rgba(7, 14, 22, 0.04) 66.65%,
          rgba(7, 14, 22, 0.4) 99.91%
        );
      }

      .amst-gallery__item-delete {
        display: inline-flex;
      }

      .amst-gallery__item-name,
      .amst-gallery__item-drag {
        display: block;
      }
    }
  }

  // Image
  &__item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  // Name
  &__item-name {
    position: absolute;
    inset-inline-start: 12px;
    bottom: 12px;
    z-index: 2;
    display: none;
    width: calc(100% - 24px);
    margin: 0;
    overflow: hidden;
    color: var(--primitive-white);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  // Delete
  &__item-delete {
    position: absolute;
    inset-block-start: 12px;
    inset-inline-end: 13px;
    z-index: 2;
    display: none;
  }

  // Reorder
  &__item-reorder {
    position: absolute;
    inset-block-start: 12px;
    inset-inline-start: 44px;
    z-index: 2;
  }

  &__item-reorder-button {
    min-width: 0;
  }

  // Drag
  &__item-drag {
    position: absolute;
    inset-block-start: 18px;
    inset-inline-start: 15px;
    z-index: 2;
    display: none;
    cursor: grab;
  }

  // Error
  &__error {
    color: var(--map-status-error-symbol-1);
  }
}
</style>
