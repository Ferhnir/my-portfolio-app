<script setup lang="ts">
withDefaults(defineProps<{
    variant?: 'primary' | 'danger'
    type?: 'button' | 'submit'
    disabled?: boolean
    full?: boolean
}>(), {
    variant: 'primary',
    type: 'button',
    disabled: false,
    full: true,
})
</script>

<template>
  <button
      :type="type"
      :disabled="disabled"
      class="cursor-pointer rounded-md text-[11px] font-bold uppercase tracking-widest font-cyber-display px-3 py-2.5 transition duration-150 disabled:opacity-60 disabled:pointer-events-none"
      :class="[
          full ? 'w-full' : 'min-w-0 flex-1',
          variant === 'danger'
              ? 'flex items-center justify-center gap-2 border border-linear-red text-linear-red hover:bg-black/25'
              : 'bg-linear-green text-linear-base hover:brightness-90',
      ]"
  >
    <slot />
  </button>
</template>
