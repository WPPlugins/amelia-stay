<template>
  <!-- Detail Section -->
  <DrawerSection>
    <div
      class="am-flex am-flex-direction-column"
      :class="contentGap === 20 ? 'am-gap-20' : 'am-gap-16'"
    >
      <div class="am-flex am-align-items-center am-gap-8">
        <AmIcon :name="icon" type="line" color="var(--map-base-danube-symbol-2)" />
        <h3 class="am-m-0 medium-14">{{ title }}</h3>
        <AmBadge v-if="count !== undefined" class="am-ml-auto" color="skyBlue" size="s">{{
          count
        }}</AmBadge>
      </div>
      <slot />
    </div>
  </DrawerSection>
  <!-- /Detail Section -->
</template>
<script setup lang="ts">
withDefaults(defineProps<{ title: string; icon: string; count?: number; contentGap?: 16 | 20 }>(), {
  contentGap: 16,
})
</script>
