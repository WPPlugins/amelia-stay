export interface GalleryPicture {
  attachmentId: number
  imageUrl: string
  thumbnailUrl: string
  filename: string
  position: number
  caption: string | null
  alt?: string
}
