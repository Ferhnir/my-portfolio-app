<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import CurrencySelect from '@/components/CurrencySelect.vue'
import CustomerAddressFields from '@/components/CustomerAddressFields.vue'
import {
    emptyAddressDraft,
    isAddressDraftComplete,
} from '@/types/completedTask'
import type { AddressDraft } from '@/types/completedTask'

const props = defineProps<{
    open: boolean
    pending?: boolean
    error?: string
}>()

const emit = defineEmits<{
    close: []
    submit: [payload: {
        name: string
        email: string
        phone: string | null
        hourlyRate: string
        currency: string
        addresses: AddressDraft[]
    }]
}>()

const step = ref(1)
const firstName = ref('')
const surname = ref('')
const email = ref('')
const phones = ref<string[]>([''])
const addresses = ref<AddressDraft[]>([emptyAddressDraft(true)])
const hourlyRate = ref('')
const currency = ref('')

const steps = [
    { id: 1, label: 'Client' },
    { id: 2, label: 'Address' },
    { id: 3, label: 'Billing' },
] as const

const fullName = computed(() => [firstName.value.trim(), surname.value.trim()].filter(Boolean).join(' '))

const phoneValue = computed(() => {
    const values = phones.value.map((phone) => phone.trim()).filter(Boolean)

    return values.length ? values.join(' / ') : null
})

const canStep1 = computed(() => (
    firstName.value.trim() !== ''
    && surname.value.trim() !== ''
    && email.value.trim() !== ''
))

const canStep2 = computed(() => (
    addresses.value.length > 0
    && addresses.value.every(isAddressDraftComplete)
))

const canStep3 = computed(() => (
    text(hourlyRate.value) !== ''
    && currency.value !== ''
))

function text(value: string) {
    return String(value ?? '').trim()
}

function reset() {
    step.value = 1
    firstName.value = ''
    surname.value = ''
    email.value = ''
    phones.value = ['']
    addresses.value = [emptyAddressDraft(true)]
    hourlyRate.value = ''
    currency.value = ''
}

function close() {
    if (props.pending) {
        return
    }

    emit('close')
}

function onKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        close()
    }
}

watch(() => props.open, (open) => {
    if (open) {
        reset()
        window.addEventListener('keydown', onKey)
        return
    }

    window.removeEventListener('keydown', onKey)
})

function addPhone() {
    phones.value.push('')
}

function removePhone(index: number) {
    if (phones.value.length === 1) {
        phones.value[0] = ''
        return
    }

    phones.value.splice(index, 1)
}

function addAddress() {
    addresses.value.push(emptyAddressDraft(false))
}

function removeAddress(index: number) {
    if (addresses.value.length === 1) {
        return
    }

    addresses.value.splice(index, 1)

    if (!addresses.value.some((address) => address.is_primary)) {
        addresses.value[0].is_primary = true
    }
}

function markPrimary(index: number) {
    addresses.value = addresses.value.map((address, current) => ({
        ...address,
        is_primary: current === index,
    }))
}

function next() {
    if (step.value === 1 && canStep1.value) {
        step.value = 2
        return
    }

    if (step.value === 2 && canStep2.value) {
        step.value = 3
    }
}

function back() {
    if (step.value > 1) {
        step.value -= 1
    }
}

function submit() {
    if (!canStep1.value || !canStep2.value || !canStep3.value) {
        return
    }

    emit('submit', {
        name: fullName.value,
        email: email.value.trim(),
        phone: phoneValue.value,
        hourlyRate: text(hourlyRate.value),
        currency: currency.value,
        addresses: addresses.value,
    })
}
</script>

<template>
  <Teleport to="body">
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-6 py-8"
        @click.self="close"
    >
      <form
          role="dialog"
          aria-modal="true"
          aria-labelledby="create-client-title"
          class="max-h-full w-full max-w-lg space-y-5 overflow-y-auto rounded-md border border-linear-border bg-linear-surface p-6"
          @submit.prevent="step === 3 ? submit() : next()"
      >
        <div class="flex items-start justify-between gap-4">
          <div class="space-y-1">
            <h2 id="create-client-title" class="text-sm font-bold uppercase tracking-widest text-linear-text">
              Add new client
            </h2>
            <p class="text-[11px] uppercase tracking-wide text-linear-secondary">
              Step {{ step }} of 3 · {{ steps[step - 1].label }}
            </p>
          </div>
          <button
              type="button"
              class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-sm leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
              aria-label="Close"
              :disabled="pending"
              @click="close"
          >
            ×
          </button>
        </div>

        <ol
            class="flex w-full items-center gap-3 overflow-x-auto rounded-xl border border-linear-border bg-linear-field px-4 py-3"
            aria-label="Create client progress"
        >
          <template v-for="(item, index) in steps" :key="item.id">
            <li
                class="flex shrink-0 items-center gap-2 text-sm"
                :class="step >= item.id ? 'text-linear-green' : 'text-linear-muted'"
                :aria-current="step === item.id ? 'step' : undefined"
            >
              <span
                  class="flex h-6 w-6 items-center justify-center rounded-full border text-[11px] font-bold"
                  :class="step >= item.id ? 'border-linear-green' : 'border-linear-muted'"
              >
                {{ item.id }}
              </span>
              <span class="whitespace-nowrap font-medium">{{ item.label }}</span>
            </li>
            <li
                v-if="index < steps.length - 1"
                aria-hidden="true"
                class="shrink-0 text-sm font-semibold tracking-widest"
                :class="step > item.id ? 'text-linear-green' : 'text-linear-muted'"
            >
              »
            </li>
          </template>
        </ol>

        <div v-if="step === 1" class="space-y-3">
          <div class="grid gap-3 sm:grid-cols-2">
            <label class="block space-y-2" for="create-first-name">
              <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Name</span>
              <BaseInput id="create-first-name" v-model="firstName" name="first_name" required placeholder="Alex" autocomplete="given-name" />
            </label>
            <label class="block space-y-2" for="create-surname">
              <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Surname</span>
              <BaseInput id="create-surname" v-model="surname" name="surname" required placeholder="Smith" autocomplete="family-name" />
            </label>
          </div>
          <label class="block space-y-2" for="create-email">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Email</span>
            <BaseInput id="create-email" v-model="email" name="email" type="email" required placeholder="client@example.com" autocomplete="email" />
          </label>
          <div
              v-for="(phone, index) in phones"
              :key="index"
              class="space-y-2"
          >
            <div class="flex items-center justify-between gap-3">
              <label class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary" :for="`create-phone-${index}`">
                Phone {{ phones.length > 1 ? index + 1 : '' }}
              </label>
              <button
                  v-if="phones.length > 1 || phone.trim() !== ''"
                  type="button"
                  class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-red"
                  @click="removePhone(index)"
              >
                Remove
              </button>
            </div>
            <BaseInput
                :id="`create-phone-${index}`"
                v-model="phones[index]"
                name="phone"
                plain
                placeholder="+48 500 000 000"
                autocomplete="tel"
            />
          </div>
          <button
              type="button"
              class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-green"
              @click="addPhone"
          >
            Add another phone
          </button>
        </div>

        <div v-else-if="step === 2" class="space-y-4">
          <div
              v-for="(address, index) in addresses"
              :key="index"
              class="space-y-3 rounded-md border border-linear-border p-3"
          >
            <div class="flex items-center justify-between gap-3">
              <p class="text-[11px] font-bold uppercase tracking-widest text-linear-secondary">
                Address {{ addresses.length > 1 ? index + 1 : '' }}
              </p>
              <div class="flex items-center gap-3">
                <button
                    v-if="addresses.length > 1"
                    type="button"
                    class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-secondary hover:text-linear-green"
                    @click="markPrimary(index)"
                >
                  {{ address.is_primary ? 'Primary' : 'Make primary' }}
                </button>
                <button
                    v-if="addresses.length > 1"
                    type="button"
                    class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-red"
                    @click="removeAddress(index)"
                >
                  Remove
                </button>
              </div>
            </div>
            <CustomerAddressFields :id-prefix="`modal-address-${index}`" v-model="addresses[index]" />
          </div>
          <button
              type="button"
              class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-md border border-dashed border-linear-green px-3 py-3 text-[11px] font-bold uppercase tracking-widest text-linear-green hover:bg-linear-field"
              @click="addAddress"
          >
            <FontAwesomeIcon :icon="['fas', 'plus']" />
            Add another address
          </button>
        </div>

        <div v-else class="space-y-3">
          <label class="block space-y-2" for="create-rate">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Hourly rate, netto</span>
            <BaseInput id="create-rate" v-model="hourlyRate" name="hourly_rate" type="number" required min="0" step="0.01" placeholder="150.00" />
          </label>
          <label class="block space-y-2" for="create-currency">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Currency</span>
            <CurrencySelect id="create-currency" v-model="currency" dropdown />
          </label>
        </div>

        <p v-if="error" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ error }}</p>

        <div class="flex items-center justify-between gap-3">
          <button
              v-if="step > 1"
              type="button"
              class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-secondary hover:text-linear-green disabled:opacity-60"
              :disabled="pending"
              @click="back"
          >
            Back
          </button>
          <span v-else></span>
          <div class="min-w-[9rem]">
            <BaseButton
                v-if="step < 3"
                type="submit"
                :disabled="pending || (step === 1 ? !canStep1 : !canStep2)"
            >
              Continue
            </BaseButton>
            <BaseButton
                v-else
                type="submit"
                :disabled="pending || !canStep3"
            >
              Create client
            </BaseButton>
          </div>
        </div>
      </form>
    </div>
  </Teleport>
</template>
