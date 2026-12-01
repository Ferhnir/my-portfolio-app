<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { ApiError } from '@/api/client'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import { useCurrencyButtons } from '@/composables/useCurrencyButtons'
import { currencies, majorCurrencies } from '@/data/currencies'

const { buttons, open, closeDefaults, save } = useCurrencyButtons()
const query = ref('')
const chosen = ref<string[]>([])
const error = ref('')
const pending = ref(false)

const options = computed(() => {
    const extras = chosen.value.flatMap((code) => {
        if (majorCurrencies.some((currency) => currency.code === code)) {
            return []
        }

        const currency = currencies.find((item) => item.code === code)

        return currency ? [currency] : []
    })

    return [...extras, ...majorCurrencies]
})

const visible = computed(() => {
    const term = query.value.trim().toLowerCase()

    if (term === '') {
        return options.value
    }

    return options.value.filter((currency) => {
        return currency.code.toLowerCase().includes(term) || currency.name.toLowerCase().includes(term)
    })
})

watch(open, (isOpen) => {
    if (!isOpen) {
        return
    }

    query.value = ''
    error.value = ''
    chosen.value = [...buttons.value]
})

function toggle(code: string) {
    if (chosen.value.includes(code)) {
        chosen.value = chosen.value.filter((item) => item !== code)
        return
    }

    chosen.value = [...chosen.value, code]
}

async function onSave() {
    error.value = ''
    pending.value = true

    try {
        await save(chosen.value)
    } catch (reason) {
        error.value = reason instanceof ApiError ? reason.message : 'Could not save the currencies.'
    } finally {
        pending.value = false
    }
}
</script>

<template>
  <Teleport to="body">
    <div
        v-if="open"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 px-6 py-8"
        @click.self="closeDefaults"
    >
      <form
          role="dialog"
          aria-modal="true"
          aria-labelledby="currency-defaults-title"
          class="flex max-h-full w-full max-w-lg flex-col gap-4 overflow-hidden rounded-md border border-linear-border bg-linear-surface p-6"
          @submit.prevent="onSave"
      >
        <div class="flex items-start justify-between gap-4">
          <h2 id="currency-defaults-title" class="text-sm font-bold uppercase tracking-widest text-linear-text">Currencies</h2>
          <button
              type="button"
              class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-sm leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
              aria-label="Close"
              @click="closeDefaults"
          >
            ×
          </button>
        </div>
        <label class="block space-y-2" for="currency-search">
          <span class="sr-only">Search currencies</span>
          <BaseInput id="currency-search" v-model="query" name="search" plain placeholder="Search currencies" autocomplete="off" />
        </label>
        <div class="min-h-0 flex-1 space-y-1 overflow-y-auto">
          <label
              v-for="currency in visible"
              :key="currency.code"
              class="flex cursor-pointer items-center gap-3 rounded-md border border-transparent px-3 py-2 hover:border-linear-border hover:bg-linear-field"
          >
            <input
                class="h-4 w-4 accent-[#8cff00]"
                type="checkbox"
                :checked="chosen.includes(currency.code)"
                @change="toggle(currency.code)"
            >
            <span class="text-xs font-bold uppercase tracking-wide text-linear-text">{{ currency.code }}</span>
            <span class="truncate text-xs text-linear-secondary">{{ currency.name }}</span>
          </label>
        </div>
        <p v-if="error" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ error }}</p>
        <BaseButton type="submit" :disabled="pending || chosen.length === 0">Save currencies</BaseButton>
      </form>
    </div>
  </Teleport>
</template>
