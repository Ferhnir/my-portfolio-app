<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useCurrencyButtons } from '@/composables/useCurrencyButtons'
import { currencies } from '@/data/currencies'

defineProps<{
    id?: string
    labelledBy?: string
    dropdown?: boolean
}>()

const model = defineModel<string>({ required: true })
const { buttons, load, openDefaults } = useCurrencyButtons()

const choices = computed(() => {
    const codes = [...buttons.value]

    if (model.value !== '' && !codes.includes(model.value)) {
        codes.push(model.value)
    }

    return codes
})

function symbol(code: string) {
    try {
        const part = new Intl.NumberFormat('en', {
            style: 'currency',
            currency: code,
            currencyDisplay: 'narrowSymbol',
        }).formatToParts(0).find((item) => item.type === 'currency')

        return part?.value || code
    } catch {
        return code
    }
}

function nameFor(code: string) {
    return currencies.find((currency) => currency.code === code)?.name || code
}

onMounted(() => {
    void load()
})
</script>

<template>
  <select
      v-if="dropdown"
      :id="id"
      v-model="model"
      name="currency"
      required
      class="w-full cursor-pointer rounded-md border border-linear-border bg-linear-field py-2 pl-3 pr-9 text-xs font-cyber-display text-linear-text outline-none focus:border-linear-border-hover"
  >
    <option value="" disabled>Select a currency</option>
    <option v-for="code in choices" :key="code" :value="code">
      {{ symbol(code) }} {{ nameFor(code) }}
    </option>
  </select>
  <div
      v-else
      class="flex w-full items-stretch gap-2"
      role="radiogroup"
      :aria-labelledby="labelledBy || undefined"
      :aria-label="labelledBy ? undefined : 'Currency'"
  >
    <button
        v-for="code in choices"
        :key="code"
        type="button"
        role="radio"
        class="flex min-h-10 min-w-0 flex-1 cursor-pointer items-center justify-center rounded-md border px-2 py-2 text-center text-xs font-bold leading-tight"
        :class="model === code ? 'border-linear-green bg-linear-field text-linear-green' : 'border-linear-border bg-linear-field text-linear-text hover:border-linear-border-hover'"
        :aria-checked="model === code"
        @click="model = code"
    >
      {{ symbol(code) }} {{ nameFor(code) }}
    </button>
    <button
        type="button"
        class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center self-center rounded-md bg-[#f5c518] text-black"
        aria-label="Choose currencies"
        title="Choose currencies"
        @click="openDefaults"
    >
      <FontAwesomeIcon :icon="['fas', 'gear']" />
    </button>
  </div>
</template>
