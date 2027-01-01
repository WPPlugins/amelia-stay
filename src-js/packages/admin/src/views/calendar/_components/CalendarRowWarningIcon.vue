<template>
  <!-- Row Warning -->
  <AmTooltip :content="t('calendar.timeline.roomConflict')" :trigger="['hover', 'focus']">
    <span
      class="am-flex am-align-items-center"
      :aria-label="t('calendar.timeline.roomConflict')"
      role="img"
      tabindex="0"
    >
      <AmIcon
        name="warning"
        category="global"
        type="line"
        size="d"
        outer-size="24px"
        color="var(--theme-accent-error-2)"
      />
    </span>
  </AmTooltip>
  <!-- /Row Warning -->
</template>
<script setup lang="ts">
const { t } = useI18n()
</script>
