/** How far from the end still counts as reading the end (a pixel rounding, a nudged wheel). */
export const TRANSCRIPT_END_SLACK_PX = 40

/** Room left above new content that is brought into view at the top. */
export const TRANSCRIPT_ANCHOR_GAP_PX = 8

/** The scroll state of the transcript (an element, or the numbers of one in a test). */
export interface WelcomeAiTranscriptBox {
  scrollTop: number
  clientHeight: number
  scrollHeight: number
}

/** Whether the transcript shows its end. */
export const isTranscriptAtEnd = (box: WelcomeAiTranscriptBox): boolean =>
  box.scrollHeight - box.scrollTop - box.clientHeight <= TRANSCRIPT_END_SLACK_PX

/**
 * Where a transcript that follows the conversation scrolls to. The end, unless that would take the
 * start of the newest content (`anchorTop`, its offset in the scrolled content) above the top: then
 * that start, so a long reply (the review) is read from its first line. It never backs up: what was
 * already scrolled past stays so.
 */
export const transcriptFollowTop = (
  box: WelcomeAiTranscriptBox,
  anchorTop: number | null,
): number => {
  const end = Math.max(0, box.scrollHeight - box.clientHeight)
  const target =
    anchorTop === null ? end : Math.min(end, Math.max(0, anchorTop - TRANSCRIPT_ANCHOR_GAP_PX))

  return Math.max(box.scrollTop, target)
}

/**
 * Whether a scroll was the user's: the transcript is not where it was last put (a scroll the
 * component made itself also fires a scroll event). Browsers round scroll positions.
 */
export const isUserScroll = (scrollTop: number, ownTop: number | null): boolean =>
  ownTop === null || Math.abs(scrollTop - ownTop) > 1
