<script setup lang="ts">
import BaseButton from '@/components/BaseButton.vue'
import { formatMoney } from '@/types/completedTask'
import type { PortalBalance } from '@/types/completedTask'

defineProps<{
    balances: PortalBalance[]
    signingOut?: boolean
}>()

const emit = defineEmits<{
    signOut: []
}>()
</script>

<template>
  <aside class="flex w-full flex-col gap-3 self-start">
    <section class="space-y-3 rounded-md border border-linear-border bg-linear-surface p-4">
      <h2 class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Open balance</h2>
      <div v-if="balances.length" class="space-y-2">
        <p
            v-for="balance in balances"
            :key="balance.currency"
            class="text-lg font-bold tabular-nums text-linear-red"
        >
          {{ formatMoney(Number(balance.open), balance.currency) }}
        </p>
      </div>
      <p v-else class="text-sm font-bold uppercase tracking-wide text-linear-green">Settled</p>
    </section>

    <section class="space-y-2 rounded-md border border-dashed border-linear-border bg-linear-surface/60 p-4 opacity-60">
      <h2 class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Make a payment</h2>
      <p class="text-[11px] uppercase tracking-wide text-linear-muted">Coming soon</p>
      <BaseButton type="button" disabled>Pay balance</BaseButton>
    </section>

    <section class="space-y-2 rounded-md border border-dashed border-linear-border bg-linear-surface/60 p-4 opacity-60">
      <h2 class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Invoice request</h2>
      <p class="text-[11px] uppercase tracking-wide text-linear-muted">Coming soon</p>
      <BaseButton type="button" disabled>Request invoice</BaseButton>
    </section>

    <BaseButton type="button" :disabled="signingOut" @click="emit('signOut')">
      Sign out
    </BaseButton>
  </aside>
</template>
