<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { ApiError } from '@/api/client'
import { isAuthenticated } from '@/auth'
import BaseButton from '@/components/BaseButton.vue'
import BaseDatePicker from '@/components/BaseDatePicker.vue'
import BaseInput from '@/components/BaseInput.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import CurrencySelect from '@/components/CurrencySelect.vue'
import CustomerAddressFields from '@/components/CustomerAddressFields.vue'
import CustomerPortalAside from '@/components/CustomerPortalAside.vue'
import TaskCalendar from '@/components/TaskCalendar.vue'
import TaskDetailForm from '@/components/TaskDetailForm.vue'
import { isCustomerAuthenticated, setCustomerToken } from '@/customerAuth'
import { useCompletedTasks } from '@/composables/useCompletedTasks'
import { useCountries } from '@/composables/useCountries'
import {
    emptyAddressDraft,
    formatMoney,
    isAddressDraftComplete,
} from '@/types/completedTask'
import type { AddressDraft, CalendarTask, CompletedTask, Customer, CustomerAddress, SharedCustomer } from '@/types/completedTask'

const name = ref('')
const email = ref('')
const hourlyRate = ref('')
const currency = ref('')
const addresses = ref<AddressDraft[]>([emptyAddressDraft(true)])
const nameDraft = ref('')
const emailDraft = ref('')
const rateDraft = ref('')
const currencyDraft = ref('')
const addressDrafts = ref<Record<number, AddressDraft>>({})
const newAddress = ref(emptyAddressDraft(false))
const addingAddress = ref(false)
const rateError = ref('')
const editingRate = ref(false)
const recordingPayment = ref(false)
const paymentAmount = ref('')
const paymentCurrency = ref('')
const paymentDate = ref('')
const paymentTaskIds = ref<number[]>([])
const paymentError = ref('')
const query = ref('')
const adding = ref(false)
const ready = ref(false)
const selectedId = ref<number | null>(null)
const formError = ref('')
const taskError = ref('')
const taskRevision = ref(0)
const linkError = ref('')
const notice = ref('')
const confirmError = ref('')
const pending = ref<{
    kind: 'task' | 'link'
    customer: Customer
    task?: CompletedTask
} | null>(null)

const {
    customers,
    saving,
    error,
    load,
    createCustomer,
    addAddress,
    updateAddress,
    removeAddress,
    updateRate,
    sendLink,
    rotateAccess,
    addTask,
    updateTask,
    recordPayment,
    removeTask,
    requestAccessLink,
    openPortal,
    logoutPortal,
} = useCompletedTasks()

const { countries, load: loadCountries } = useCountries()

const sharedCustomer = ref<SharedCustomer | null>(null)
const guestEmail = ref('')
const guestNotice = ref('')
const guestError = ref('')
const guestLoading = ref(false)
const requestingLink = ref(false)

const sharedCalendarTasks = computed<CalendarTask[]>(() => (sharedCustomer.value?.tasks || []).map((task, index) => ({
    key: `shared-${index}-${task.completed_on || 'none'}`,
    title: task.title,
    notes: task.notes,
    minutes: task.minutes,
    status: task.status,
    completedOn: task.completed_on,
})))

const signingOut = ref(false)

const visibleCustomers = computed(() => {
    const term = query.value.trim().toLowerCase()

    if (term === '') {
        return customers.value
    }

    return customers.value.filter((customer) => {
        const email = customer.email?.toLowerCase() || ''

        return customer.name.toLowerCase().includes(term) || email.includes(term)
    })
})

const selectedCustomer = computed(() => customers.value.find((customer) => customer.id === selectedId.value) ?? null)

const selectedPrimaryAddress = computed(() => (
    selectedCustomer.value ? primaryAddress(selectedCustomer.value) : null
))

function draftFromAddress(address: CustomerAddress): AddressDraft {
    return {
        label: address.label ?? '',
        is_primary: address.is_primary,
        line1: address.line1,
        line2: address.line2 ?? '',
        line3: address.line3 ?? '',
        city: address.city,
        region: address.region ?? '',
        postcode: address.postcode,
        country_code: address.country_code,
    }
}

function syncAddressDrafts(customer: Customer) {
    addressDrafts.value = Object.fromEntries(
        (customer.addresses ?? []).map((address) => [address.id, draftFromAddress(address)]),
    )
}

function openRate(customer: Customer) {
    nameDraft.value = customer.name
    emailDraft.value = customer.email ?? ''
    rateDraft.value = customer.hourly_rate ?? ''
    currencyDraft.value = customer.currency ?? ''
    syncAddressDrafts(customer)
    newAddress.value = emptyAddressDraft((customer.addresses ?? []).length === 0)
    addingAddress.value = false
    rateError.value = ''
    editingRate.value = true
    void loadCountries()
}

function closeRate() {
    if (!saving.value) {
        editingRate.value = false
        addingAddress.value = false
    }
}

function countryName(code: string) {
    return countries.value.find((country) => country.code === code)?.name || code
}

function primaryAddress(customer: Customer) {
    return (customer.addresses ?? []).find((address) => address.is_primary) ?? customer.addresses?.[0] ?? null
}

function formatAddress(address: CustomerAddress) {
    return [address.line1, address.city, address.postcode, countryName(address.country_code)]
        .filter(Boolean)
        .join(', ')
}

function addCreateAddress() {
    addresses.value.push(emptyAddressDraft(false))
}

function removeCreateAddress(index: number) {
    if (addresses.value.length === 1) {
        return
    }

    addresses.value.splice(index, 1)

    if (!addresses.value.some((address) => address.is_primary)) {
        addresses.value[0].is_primary = true
    }
}

function markCreatePrimary(index: number) {
    addresses.value = addresses.value.map((address, current) => ({
        ...address,
        is_primary: current === index,
    }))
}

const canCreateCustomer = computed(() => (
    name.value.trim() !== ''
    && email.value.trim() !== ''
    && text(hourlyRate.value) !== ''
    && currency.value !== ''
    && addresses.value.length > 0
    && addresses.value.every(isAddressDraftComplete)
))

function onRateKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        closeRate()
    }
}

function remaining(task: CompletedTask) {
    if (!task.value) {
        return '0.00'
    }

    return (Number(task.value) - Number(task.paid || 0)).toFixed(2)
}

watch(paymentCurrency, (currency) => {
    const customer = selectedCustomer.value

    if (!customer || !recordingPayment.value) {
        return
    }

    paymentTaskIds.value = openTasks(customer, currency).map((task) => task.id)
})

watch(editingRate, (open) => {
    if (open) {
        window.addEventListener('keydown', onRateKey)
    } else {
        window.removeEventListener('keydown', onRateKey)
    }
})

onUnmounted(() => window.removeEventListener('keydown', onRateKey))

const calendarTasks = computed<CalendarTask[]>(() => {
    const customer = selectedCustomer.value

    if (!customer) {
        return []
    }

    return customer.tasks.map((task) => ({
        key: `${customer.id}-${task.id}`,
        title: task.title,
        notes: task.notes,
        id: task.id,
        minutes: task.minutes,
        hourlyRate: task.hourly_rate,
        currency: task.currency,
        value: task.value,
        status: task.status,
        completedOn: task.completed_on,
    }))
})

async function loadGuestPortal() {
    guestLoading.value = true
    guestError.value = ''

    try {
        if (isCustomerAuthenticated.value) {
            sharedCustomer.value = await openPortal()
            return
        }

        sharedCustomer.value = null
    } catch (reason) {
        sharedCustomer.value = null
        setCustomerToken('')
        guestError.value = reason instanceof ApiError && reason.status === 401
            ? 'Your session expired. Request a new link.'
            : 'Could not open these tasks.'
    } finally {
        guestLoading.value = false
    }
}

async function submitGuestRequest() {
    requestingLink.value = true
    guestNotice.value = ''
    guestError.value = ''

    try {
        guestNotice.value = await requestAccessLink(guestEmail.value.trim())
        guestEmail.value = ''
    } catch (reason) {
        guestError.value = reason instanceof Error ? reason.message : 'Could not send the link.'
    } finally {
        requestingLink.value = false
    }
}

async function signOutCustomer() {
    signingOut.value = true

    try {
        if (isCustomerAuthenticated.value) {
            await logoutPortal()
        }
    } catch {
        // Clear local session even if the API call fails.
    } finally {
        setCustomerToken('')
        sharedCustomer.value = null
        signingOut.value = false
    }
}

onMounted(async () => {
    if (isAuthenticated.value) {
        await load()
    } else {
        await loadGuestPortal()
    }

    ready.value = true
})

function loadCustomer(customer: Customer) {
    selectedId.value = customer.id
    notice.value = ''
}

function text(value: string | number | null | undefined) {
    return value == null ? '' : String(value).trim()
}

function todayString() {
    const today = new Date()
    const month = String(today.getMonth() + 1).padStart(2, '0')
    const day = String(today.getDate()).padStart(2, '0')

    return `${today.getFullYear()}-${month}-${day}`
}

function openTasks(customer: Customer, currency: string) {
    return customer.tasks
        .filter((task) => task.currency === currency && task.value !== null && task.status !== 'paid')
        .slice()
        .sort((left, right) => (left.completed_on ?? '9999-12-31').localeCompare(right.completed_on ?? '9999-12-31') || left.id - right.id)
}

function openPayment(customer: Customer) {
    const currency = customer.currency ?? ''
    paymentAmount.value = ''
    paymentCurrency.value = currency
    paymentDate.value = todayString()
    paymentTaskIds.value = openTasks(customer, currency).map((task) => task.id)
    paymentError.value = ''
    recordingPayment.value = true
}

function closePayment() {
    if (!saving.value) {
        recordingPayment.value = false
    }
}

async function onCreateCustomer() {
    formError.value = ''
    notice.value = ''

    try {
        const created = await createCustomer(
            name.value.trim(),
            email.value.trim(),
            text(hourlyRate.value),
            currency.value,
            addresses.value,
        )
        name.value = ''
        email.value = ''
        hourlyRate.value = ''
        currency.value = ''
        addresses.value = [emptyAddressDraft(true)]
        query.value = ''
        adding.value = false
        selectedId.value = created.id
    } catch (reason) {
        formError.value = reason instanceof ApiError
            ? reason.errors['addresses.0.country_code']?.[0]
                || reason.errors['addresses.0.line1']?.[0]
                || reason.errors['addresses.0.city']?.[0]
                || reason.errors['addresses.0.postcode']?.[0]
                || reason.errors.addresses?.[0]
                || reason.errors.currency?.[0]
                || reason.errors.hourly_rate?.[0]
                || reason.errors.email?.[0]
                || reason.errors.name?.[0]
                || reason.message
            : 'Could not add the customer.'
    }
}

async function onSaveRate(customer: Customer) {
    rateError.value = ''

    try {
        await updateRate(customer, {
            name: nameDraft.value.trim(),
            email: emailDraft.value.trim(),
            hourlyRate: text(rateDraft.value),
            currency: currencyDraft.value,
        })
        editingRate.value = false
    } catch (reason) {
        rateError.value = reason instanceof ApiError
            ? reason.errors.name?.[0] || reason.errors.email?.[0] || reason.errors.currency?.[0] || reason.errors.hourly_rate?.[0] || reason.message
            : 'Could not save the client.'
    }
}

async function onSaveAddress(customer: Customer, addressId: number) {
    const draft = addressDrafts.value[addressId]

    if (!draft || !isAddressDraftComplete(draft)) {
        rateError.value = 'Fill line 1, city, postcode, and country.'
        return
    }

    rateError.value = ''

    try {
        await updateAddress(customer, addressId, draft)
        const refreshed = customers.value.find((item) => item.id === customer.id)

        if (refreshed) {
            syncAddressDrafts(refreshed)
        }
    } catch (reason) {
        rateError.value = reason instanceof ApiError
            ? reason.errors.country_code?.[0] || reason.errors.line1?.[0] || reason.errors.city?.[0] || reason.errors.postcode?.[0] || reason.message
            : 'Could not save the address.'
    }
}

async function onAddAddress(customer: Customer) {
    if (!isAddressDraftComplete(newAddress.value)) {
        rateError.value = 'Fill line 1, city, postcode, and country.'
        return
    }

    rateError.value = ''

    try {
        await addAddress(customer, newAddress.value)
        const refreshed = customers.value.find((item) => item.id === customer.id)

        if (refreshed) {
            syncAddressDrafts(refreshed)
            newAddress.value = emptyAddressDraft(false)
            addingAddress.value = false
        }
    } catch (reason) {
        rateError.value = reason instanceof ApiError
            ? reason.errors.country_code?.[0] || reason.errors.line1?.[0] || reason.errors.city?.[0] || reason.errors.postcode?.[0] || reason.message
            : 'Could not add the address.'
    }
}

async function onRemoveAddress(customer: Customer, addressId: number) {
    if ((customer.addresses ?? []).length <= 1) {
        rateError.value = 'Keep at least one address.'
        return
    }

    rateError.value = ''

    try {
        await removeAddress(customer, addressId)
        const refreshed = customers.value.find((item) => item.id === customer.id)

        if (refreshed) {
            syncAddressDrafts(refreshed)
        }
    } catch (reason) {
        rateError.value = reason instanceof ApiError ? reason.message : 'Could not remove the address.'
    }
}

async function onSaveTask(customer: Customer, task: CalendarTask | null, date: string, payload: { title: string, notes: string, minutes: number, hourlyRate: string, currency: string }) {
    taskError.value = ''

    try {
        if (task?.id) {
            await updateTask(customer, task.id, { ...payload, completedOn: task.completedOn || date })
            return
        }

        await addTask(customer, { ...payload, completedOn: date })
        taskRevision.value += 1
    } catch (reason) {
        taskError.value = reason instanceof ApiError ? reason.message : 'Could not save the task.'
    }
}

async function onRecordPayment(customer: Customer) {
    paymentError.value = ''

    try {
        await recordPayment(customer, {
            amount: text(paymentAmount.value),
            currency: paymentCurrency.value,
            paidOn: paymentDate.value,
            taskIds: paymentTaskIds.value,
        })
        recordingPayment.value = false
    } catch (reason) {
        paymentError.value = reason instanceof ApiError
            ? reason.errors.completed_task_ids?.[0] || reason.errors.currency?.[0] || reason.errors.amount?.[0] || reason.message
            : 'Could not record the payment.'
    }
}

async function onSendLink(customer: Customer) {
    linkError.value = ''
    notice.value = ''

    try {
        notice.value = await sendLink(customer)
    } catch (reason) {
        linkError.value = reason instanceof ApiError
            ? reason.errors.email?.[0] || reason.message
            : 'Could not send the link.'
    }
}

function removeFromCalendar(key: string) {
    const customerId = Number(key.split('-')[0])
    const taskId = Number(key.split('-')[1])
    const customer = customers.value.find((item) => item.id === customerId)
    const task = customer?.tasks.find((item) => item.id === taskId)

    if (customer && task) {
        ask('task', customer, task)
    }
}

function ask(kind: 'task' | 'link', customer: Customer, task?: CompletedTask) {
    confirmError.value = ''
    pending.value = { kind, customer, task }
}

function confirmTitle() {
    return pending.value?.kind === 'link' ? 'Replace link' : 'Delete task'
}

function confirmMessage() {
    const current = pending.value

    if (!current) {
        return ''
    }

    if (current.kind === 'link') {
        return `Replace the link for ${current.customer.name}? The old link will stop working.`
    }

    return `Delete ${current.task?.title}?`
}

function confirmLabel() {
    return pending.value?.kind === 'link' ? 'Replace link' : 'Delete'
}

async function onConfirm() {
    const current = pending.value

    if (!current) {
        return
    }

    confirmError.value = ''

    try {
        if (current.kind === 'link') {
            await rotateAccess(current.customer)
            notice.value = `New link ready for ${current.customer.name}.`
        } else if (current.task) {
            await removeTask(current.customer, current.task)
        }

        pending.value = null
    } catch (reason) {
        confirmError.value = reason instanceof ApiError ? reason.message : 'Could not finish that.'
    }
}
</script>

<template>
  <div class="mx-auto max-w-7xl space-y-8 p-8">
    <header class="flex flex-wrap items-end justify-between gap-4 border-b border-linear-border pb-6">
      <div class="space-y-2">
        <h1 class="flex items-center gap-3 text-[22px] font-bold uppercase tracking-tight text-linear-text">
          <span class="text-linear-green">//</span>
          Completed tasks
        </h1>
        <p v-if="isAuthenticated" class="text-xs font-medium uppercase tracking-wide text-linear-blue">
          Work you finished, with a private link for each customer.
        </p>
        <p v-else-if="sharedCustomer" class="text-xs font-medium uppercase tracking-wide text-linear-blue">
          Work finished for {{ sharedCustomer.name }}.
        </p>
        <p v-else class="text-xs font-medium uppercase tracking-wide text-linear-blue">
          Request a one-time link to open your calendar.
        </p>
      </div>

    </header>

    <template v-if="!isAuthenticated">
      <p v-if="guestLoading || !ready" class="text-xs uppercase tracking-wide text-linear-secondary">Loading tasks.</p>
      <p v-else-if="guestError" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ guestError }}</p>
      <div v-else-if="sharedCustomer" class="grid w-full grid-cols-1 gap-4 md:grid-cols-3 md:items-start">
        <div class="min-w-0 md:col-span-2">
          <TaskCalendar :tasks="sharedCalendarTasks" />
        </div>
        <CustomerPortalAside
            :balances="sharedCustomer.balances || []"
            :signing-out="signingOut"
            @sign-out="signOutCustomer"
        />
      </div>
      <section v-else class="max-w-md space-y-4 border border-linear-border bg-linear-surface p-6">
        <form class="space-y-4" @submit.prevent="submitGuestRequest">
          <label class="block space-y-2" for="customer-access-email">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Email</span>
            <BaseInput
                id="customer-access-email"
                v-model="guestEmail"
                type="email"
                name="email"
                autocomplete="email"
                required
                placeholder="you@company.com"
            />
          </label>
          <p v-if="guestNotice" class="text-xs uppercase tracking-wide text-linear-green">{{ guestNotice }}</p>
          <BaseButton type="submit" :disabled="requestingLink || !guestEmail.trim()">
            {{ requestingLink ? 'Sending…' : 'Send me a link' }}
          </BaseButton>
        </form>
        <p class="text-xs uppercase tracking-wide text-linear-secondary">
          Owner?
          <RouterLink class="text-linear-green" :to="{ name: 'login' }">Log in</RouterLink>
        </p>
      </section>
    </template>

    <p v-else-if="!ready" class="text-xs uppercase tracking-wide text-linear-secondary">Loading customers.</p>
    <p v-else-if="error" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ error }}</p>

    <div v-else class="flex flex-col gap-8 lg:flex-row lg:items-start">
      <aside class="w-full shrink-0 space-y-3 lg:w-80">
        <div class="flex items-center gap-3">
          <div class="min-w-0 flex-1">
            <label class="sr-only" for="customer-search">Search customers</label>
            <BaseInput id="customer-search" v-model="query" name="search" plain placeholder="Search customers" autocomplete="off" />
          </div>
          <button
              type="button"
              class="shrink-0 cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-green"
              @click="adding = !adding"
          >
            Add
          </button>
        </div>

        <form v-if="adding" class="space-y-3 rounded-md border border-linear-border bg-linear-surface p-4" @submit.prevent="onCreateCustomer">
          <label class="block space-y-2" for="customer-name">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Name</span>
            <BaseInput id="customer-name" v-model="name" name="name" required placeholder="Customer name" />
          </label>
          <label class="block space-y-2" for="customer-email">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Email</span>
            <BaseInput id="customer-email" v-model="email" name="email" type="email" required placeholder="customer@example.com" autocomplete="off" />
          </label>
          <label class="block space-y-2" for="customer-rate">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Hourly rate, netto</span>
            <BaseInput id="customer-rate" v-model="hourlyRate" name="hourly_rate" type="number" required min="0" step="0.01" placeholder="150.00" />
          </label>
          <label class="block space-y-2" for="customer-currency">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Currency</span>
            <CurrencySelect id="customer-currency" v-model="currency" dropdown />
          </label>
          <div
              v-for="(address, index) in addresses"
              :key="index"
              class="space-y-3 border-t border-linear-border pt-3"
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
                    @click="markCreatePrimary(index)"
                >
                  {{ address.is_primary ? 'Primary' : 'Make primary' }}
                </button>
                <button
                    v-if="addresses.length > 1"
                    type="button"
                    class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-red"
                    @click="removeCreateAddress(index)"
                >
                  Remove
                </button>
              </div>
            </div>
            <CustomerAddressFields :id-prefix="`create-address-${index}`" v-model="addresses[index]" />
          </div>
          <button
              type="button"
              class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-green"
              @click="addCreateAddress"
          >
            Add another address
          </button>
          <p v-if="formError" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ formError }}</p>
          <BaseButton type="submit" :disabled="saving || !canCreateCustomer">Add customer</BaseButton>
        </form>

        <p v-if="customers.length === 0" class="text-xs uppercase tracking-wide text-linear-secondary">No customers yet.</p>
        <p v-else-if="visibleCustomers.length === 0" class="text-xs uppercase tracking-wide text-linear-secondary">No customers match.</p>

        <ul v-else class="space-y-1">
          <li v-for="customer in visibleCustomers" :key="customer.id">
            <button
                type="button"
                class="group flex w-full cursor-pointer items-center justify-between gap-3 rounded-md border px-3 py-2 text-left"
                :class="selectedId === customer.id ? 'border-linear-green bg-linear-field' : 'border-transparent hover:border-linear-border hover:bg-linear-field'"
                @click="loadCustomer(customer)"
            >
              <span class="flex min-w-0 items-center gap-3">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-linear-green" aria-hidden="true"></span>
                <span class="min-w-0 transition-transform duration-200 ease-out group-hover:translate-x-2.5 group-focus-visible:translate-x-2.5">
                  <span class="block truncate text-xs font-bold uppercase tracking-wide text-linear-text">{{ customer.name }}</span>
                  <span v-if="customer.email" class="block truncate text-[10px] tracking-wide text-linear-blue">{{ customer.email }}</span>
                </span>
              </span>
              <span class="shrink-0 text-[11px] font-bold uppercase tracking-widest text-linear-green opacity-0 transition-opacity group-hover:opacity-100 group-focus:opacity-100">
                Load
              </span>
            </button>
          </li>
        </ul>
      </aside>

      <div class="min-w-0 flex-1 space-y-6">
        <p v-if="notice" class="break-all text-xs text-linear-green" role="status">{{ notice }}</p>
        <p v-if="!selectedCustomer" class="text-xs uppercase tracking-wide text-linear-secondary">Load a customer to see their tasks.</p>
        <TaskCalendar :key="selectedId ?? 'none'" :tasks="calendarTasks" @remove="removeFromCalendar">
          <template v-if="selectedCustomer" #detail="{ task, adding, date, remove }">
            <TaskDetailForm
                v-if="task || adding"
                :task="task"
                :revision="taskRevision"
                :pending="saving"
                :default-rate="selectedCustomer.hourly_rate"
                :default-currency="selectedCustomer.currency"
                @save="onSaveTask(selectedCustomer, task, date || '', $event)"
                @remove="task && remove(task.key)"
            />
            <p v-else class="text-xs uppercase tracking-wide text-linear-secondary">No tasks on this day.</p>
            <p v-if="taskError" class="mt-3 text-xs uppercase tracking-wide text-linear-red" role="alert">{{ taskError }}</p>
          </template>
        </TaskCalendar>

        <article v-if="selectedCustomer" class="relative max-w-3xl space-y-4 rounded-md border border-linear-border bg-linear-surface p-6">
          <button
              type="button"
              class="absolute top-4 right-4 flex h-8 w-8 cursor-pointer items-center justify-center rounded-md bg-[#f5c518] text-black"
              aria-label="Edit client"
              title="Edit client"
              @click="openRate(selectedCustomer)"
          >
            <FontAwesomeIcon :icon="['fas', 'gear']" />
          </button>
          <div class="space-y-2 pr-12">
            <h2 class="text-sm font-bold uppercase tracking-wide text-linear-text">{{ selectedCustomer.name }}</h2>
            <p class="text-xs" :class="selectedCustomer.email ? 'text-linear-blue' : 'text-linear-muted'">
              {{ selectedCustomer.email || '(no email)' }}
            </p>
            <p class="text-xs font-bold tabular-nums text-linear-text">
              <template v-if="selectedCustomer.hourly_rate && selectedCustomer.currency">
                {{ formatMoney(Number(selectedCustomer.hourly_rate), selectedCustomer.currency) }}
                <span class="ml-2 text-[11px] font-bold uppercase tracking-widest text-linear-secondary">netto / h</span>
              </template>
              <span v-else class="text-linear-muted">—</span>
            </p>
            <p v-if="selectedPrimaryAddress" class="text-xs text-linear-secondary">
              {{ formatAddress(selectedPrimaryAddress) }}
              <span v-if="(selectedCustomer.addresses?.length ?? 0) > 1" class="ml-2 uppercase tracking-wide text-linear-muted">
                +{{ (selectedCustomer.addresses?.length ?? 1) - 1 }} more
              </span>
            </p>
            <ul v-if="selectedCustomer.payments.length" class="space-y-1">
              <li v-for="payment in selectedCustomer.payments" :key="payment.id" class="text-xs uppercase tracking-wide text-linear-secondary">
                {{ payment.paid_on }} · {{ formatMoney(Number(payment.amount), payment.currency) }}
              </li>
            </ul>
            <p class="text-xs uppercase tracking-wide text-linear-secondary">
              Send a one-time email link. Generate new clears open portal sessions.
            </p>
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <BaseButton type="button" variant="danger" :disabled="saving" @click="ask('link', selectedCustomer)">Revoke sessions</BaseButton>
            <BaseButton type="button" :disabled="saving || !selectedCustomer.email" @click="onSendLink(selectedCustomer)">Send link</BaseButton>
          </div>
          <p v-if="linkError" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ linkError }}</p>
          <hr class="border-linear-border">
          <BaseButton type="button" :disabled="saving" @click="openPayment(selectedCustomer)">Make a payment</BaseButton>
        </article>
      </div>
    </div>

    <Teleport to="body">
      <div
          v-if="editingRate && selectedCustomer"
          class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-6 py-8"
          @click.self="closeRate"
      >
        <form
            role="dialog"
            aria-modal="true"
            aria-labelledby="rate-title"
            class="max-h-full w-full max-w-lg space-y-4 overflow-y-auto rounded-md border border-linear-border bg-linear-surface p-6"
            @submit.prevent="onSaveRate(selectedCustomer)"
        >
          <div class="flex items-start justify-between gap-4">
            <h2 id="rate-title" class="text-sm font-bold uppercase tracking-widest text-linear-text">Edit client</h2>
            <button
                type="button"
                class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-sm leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
                aria-label="Close"
                @click="closeRate"
            >
              ×
            </button>
          </div>
          <label class="block space-y-2" for="saved-name">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Name</span>
            <BaseInput id="saved-name" v-model="nameDraft" name="name" required placeholder="Customer name" />
          </label>
          <label class="block space-y-2" for="saved-email">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Email</span>
            <BaseInput id="saved-email" v-model="emailDraft" name="email" type="email" placeholder="customer@example.com" autocomplete="off" />
          </label>
          <label class="block space-y-2" for="saved-rate">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Hourly rate, netto</span>
            <BaseInput id="saved-rate" v-model="rateDraft" name="hourly_rate" type="number" required min="0" step="0.01" placeholder="150.00" />
          </label>
          <label class="block space-y-2" for="saved-currency">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Currency</span>
            <CurrencySelect id="saved-currency" v-model="currencyDraft" dropdown />
          </label>
          <BaseButton type="submit" :disabled="saving || nameDraft.trim() === '' || text(rateDraft) === '' || currencyDraft === ''">Save client</BaseButton>

          <div class="space-y-4 border-t border-linear-border pt-4">
            <div class="flex items-center justify-between gap-3">
              <h3 class="text-sm font-bold uppercase tracking-widest text-linear-text">Addresses</h3>
              <button
                  type="button"
                  class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-green"
                  @click="addingAddress = !addingAddress"
              >
                {{ addingAddress ? 'Cancel' : 'Add address' }}
              </button>
            </div>

            <div
                v-for="address in selectedCustomer.addresses ?? []"
                :key="address.id"
                class="space-y-3 rounded-md border border-linear-border p-3"
            >
              <div class="flex items-center justify-between gap-3">
                <p class="text-[11px] font-bold uppercase tracking-widest text-linear-secondary">
                  {{ address.label || 'Address' }}
                  <span v-if="address.is_primary" class="ml-2 text-linear-green">Primary</span>
                </p>
                <button
                    v-if="(selectedCustomer.addresses?.length ?? 0) > 1"
                    type="button"
                    class="cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-red"
                    :disabled="saving"
                    @click="onRemoveAddress(selectedCustomer, address.id)"
                >
                  Remove
                </button>
              </div>
              <CustomerAddressFields
                  v-if="addressDrafts[address.id]"
                  :id-prefix="`edit-address-${address.id}`"
                  v-model="addressDrafts[address.id]"
                  show-primary
              />
              <BaseButton
                  type="button"
                  :disabled="saving || !addressDrafts[address.id] || !isAddressDraftComplete(addressDrafts[address.id])"
                  @click="onSaveAddress(selectedCustomer, address.id)"
              >
                Save address
              </BaseButton>
            </div>

            <div v-if="addingAddress" class="space-y-3 rounded-md border border-dashed border-linear-border p-3">
              <p class="text-[11px] font-bold uppercase tracking-widest text-linear-secondary">New address</p>
              <CustomerAddressFields
                  id-prefix="new-address"
                  v-model="newAddress"
                  :show-primary="(selectedCustomer.addresses?.length ?? 0) > 0"
              />
              <BaseButton
                  type="button"
                  :disabled="saving || !isAddressDraftComplete(newAddress)"
                  @click="onAddAddress(selectedCustomer)"
              >
                Add address
              </BaseButton>
            </div>
          </div>

          <p v-if="rateError" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ rateError }}</p>
        </form>
      </div>
    </Teleport>

    <Teleport to="body">
      <div
          v-if="recordingPayment && selectedCustomer"
          class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-6 py-8"
          @click.self="closePayment"
      >
        <form
            role="dialog"
            aria-modal="true"
            aria-labelledby="payment-title"
            class="max-h-full w-full max-w-lg space-y-4 overflow-y-auto rounded-md border border-linear-border bg-linear-surface p-6"
            @submit.prevent="onRecordPayment(selectedCustomer)"
        >
          <div class="flex items-start justify-between gap-4">
            <h2 id="payment-title" class="text-sm font-bold uppercase tracking-widest text-linear-text">Add payment</h2>
            <button
                type="button"
                class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-sm leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
                aria-label="Close"
                @click="closePayment"
            >
              ×
            </button>
          </div>
          <p class="text-xs uppercase tracking-wide text-linear-secondary">The amount fills the oldest selected tasks first. A task that cannot be covered in full is partly paid.</p>
          <label class="block space-y-2" for="payment-amount">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Amount</span>
            <BaseInput id="payment-amount" v-model="paymentAmount" name="amount" type="number" required min="0.01" step="0.01" placeholder="500.00" />
          </label>
          <label class="block space-y-2" for="payment-date">
            <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Paid on</span>
            <BaseDatePicker id="payment-date" v-model="paymentDate" name="paid_on" placeholder="Payment date" />
          </label>
          <div class="block space-y-2">
            <span id="payment-currency-label" class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Currency</span>
            <CurrencySelect labelled-by="payment-currency-label" v-model="paymentCurrency" />
          </div>
          <fieldset class="space-y-2">
            <legend class="text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Tasks</legend>
            <p v-if="openTasks(selectedCustomer, paymentCurrency).length === 0" class="text-xs uppercase tracking-wide text-linear-secondary">No tasks in this currency still have an amount to pay.</p>
            <label
                v-for="task in openTasks(selectedCustomer, paymentCurrency)"
                :key="task.id"
                class="flex cursor-pointer items-start gap-3 rounded-md border border-linear-border bg-linear-field px-3 py-2"
            >
              <input v-model="paymentTaskIds" class="mt-1" type="checkbox" :value="task.id">
              <span class="min-w-0">
                <span class="block text-xs font-bold uppercase tracking-wide text-linear-text">{{ task.title }}</span>
                <span class="block text-[11px] uppercase tracking-wide text-linear-secondary">{{ remaining(task) }} of {{ task.value }} {{ task.currency }} left</span>
              </span>
            </label>
          </fieldset>
          <p v-if="paymentError" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ paymentError }}</p>
          <BaseButton type="submit" :disabled="saving || text(paymentAmount) === '' || paymentCurrency === '' || paymentDate === '' || paymentTaskIds.length === 0">Save payment</BaseButton>
        </form>
      </div>
    </Teleport>

    <ConfirmDialog
        :open="pending !== null"
        :title="confirmTitle()"
        :message="confirmMessage()"
        :confirm-label="confirmLabel()"
        :pending="saving"
        :error="confirmError"
        @confirm="onConfirm"
        @cancel="pending = null"
    />
  </div>
</template>
