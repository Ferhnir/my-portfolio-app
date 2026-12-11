<script setup lang="ts">
import BaseInput from '@/components/BaseInput.vue'
import CountrySelect from '@/components/CountrySelect.vue'
import type { AddressDraft } from '@/types/completedTask'

defineProps<{
    idPrefix: string
    showPrimary?: boolean
}>()

const model = defineModel<AddressDraft>({ required: true })
</script>

<template>
  <div class="space-y-3">
    <label class="block space-y-2" :for="`${idPrefix}-label`">
      <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Label</span>
      <BaseInput :id="`${idPrefix}-label`" v-model="model.label" name="label" placeholder="Billing" autocomplete="off" />
    </label>
    <label class="block space-y-2" :for="`${idPrefix}-line1`">
      <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Address line 1</span>
      <BaseInput :id="`${idPrefix}-line1`" v-model="model.line1" name="line1" required placeholder="10 Market Street" autocomplete="street-address" />
    </label>
    <label class="block space-y-2" :for="`${idPrefix}-line2`">
      <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Address line 2</span>
      <BaseInput :id="`${idPrefix}-line2`" v-model="model.line2" name="line2" placeholder="Suite 4" autocomplete="address-line2" />
    </label>
    <div class="grid gap-3 sm:grid-cols-2">
      <label class="block space-y-2" :for="`${idPrefix}-city`">
        <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">City</span>
        <BaseInput :id="`${idPrefix}-city`" v-model="model.city" name="city" required placeholder="London" autocomplete="address-level2" />
      </label>
      <label class="block space-y-2" :for="`${idPrefix}-postcode`">
        <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Postcode</span>
        <BaseInput :id="`${idPrefix}-postcode`" v-model="model.postcode" name="postcode" required placeholder="EC1A 1BB" autocomplete="postal-code" />
      </label>
    </div>
    <label class="block space-y-2" :for="`${idPrefix}-region`">
      <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Region</span>
      <BaseInput :id="`${idPrefix}-region`" v-model="model.region" name="region" placeholder="Optional" autocomplete="address-level1" />
    </label>
    <label class="block space-y-2" :for="`${idPrefix}-country`">
      <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Country</span>
      <CountrySelect :id="`${idPrefix}-country`" v-model="model.country_code" />
    </label>
    <label v-if="showPrimary" class="flex cursor-pointer items-center gap-2 text-xs uppercase tracking-wide text-linear-secondary">
      <input v-model="model.is_primary" type="checkbox" class="accent-linear-green" />
      Primary address
    </label>
  </div>
</template>
