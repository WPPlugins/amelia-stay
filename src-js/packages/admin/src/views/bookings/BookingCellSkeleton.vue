<template>
  <!-- Cell Structure -->
  <AmSkeleton animated :loading="true">
    <template #template>
      <div class="am-flex am-flex-direction-column am-gap-4">
        <AmSkeletonItem
          :style="{ width: shape[0] + 'px', height: shape[1] + 'px', maxWidth: '100%' }"
        />
        <AmSkeletonItem
          v-if="shape[2]"
          :style="{ width: shape[2] + 'px', height: '16px', maxWidth: '100%' }"
        />
      </div>
    </template>
  </AmSkeleton>
  <!-- /Cell Structure -->
</template>

<script setup lang="ts">
const props = defineProps<{
  variant: 'identity' | 'status' | 'total' | 'stay' | 'accommodation' | 'action' | 'optional'
}>()
const shapes = {
  identity: [160, 20, 90],
  status: [76, 20, 0],
  total: [72, 20, 0],
  stay: [108, 16, 108],
  accommodation: [120, 20, 48],
  action: [32, 32, 0],
  optional: [100, 20, 0],
}
const shape = computed(() => shapes[props.variant])
</script>
