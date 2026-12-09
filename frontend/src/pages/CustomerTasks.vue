<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError } from '@/api/client'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import TaskCalendar from '@/components/TaskCalendar.vue'
import { isCustomerAuthenticated, setCustomerToken } from '@/customerAuth'
import { useCompletedTasks } from '@/composables/useCompletedTasks'
import type { CalendarTask, SharedCustomer } from '@/types/completedTask'

const route = useRoute()
const router = useRouter()
const { openShare, openPortal, requestAccessLink, logoutPortal } = useCompletedTasks()
const customer = ref<SharedCustomer | null>(null)
const loading = ref(true)
const error = ref('')
const email = ref('')
const notice = ref('')
const requesting = ref(false)

const calendarTasks = computed<CalendarTask[]>(() => (customer.value?.tasks || []).map((task, index) => ({
    key: `${index}-${task.completed_on || 'none'}`,
    title: task.title,
    notes: task.notes,
    minutes: task.minutes,
    completedOn: task.completed_on,
})))

async function loadPortal() {
    loading.value = true
    error.value = ''

    try {
        if (isCustomerAuthenticated.value) {
            customer.value = await openPortal()
            return
        }

        const legacyToken = String(route.params.token || '')

        if (legacyToken) {
            customer.value = await openShare(legacyToken)
            return
        }

        customer.value = null
    } catch (reason) {
        customer.value = null
        setCustomerToken('')
        error.value = reason instanceof ApiError && reason.status === 401
            ? 'Your session expired. Request a new link.'
            : reason instanceof ApiError && reason.status === 404
                ? 'This link is not valid.'
                : 'Could not open these tasks.'
    } finally {
        loading.value = false
    }
}

async function submitRequest() {
    requesting.value = true
    notice.value = ''
    error.value = ''

    try {
        notice.value = await requestAccessLink(email.value.trim())
        email.value = ''
    } catch (reason) {
        error.value = reason instanceof Error ? reason.message : 'Could not send the link.'
    } finally {
        requesting.value = false
    }
}

async function signOut() {
    try {
        if (isCustomerAuthenticated.value) {
            await logoutPortal()
        }
    } catch {
        // Clear local session even if the API call fails.
    }

    setCustomerToken('')
    customer.value = null
    await router.replace({ name: 'customer-portal' })
}

onMounted(loadPortal)
</script>

<template>
  <div class="mx-auto max-w-7xl space-y-8 p-8">
    <header class="flex flex-wrap items-end justify-between gap-4 border-b border-linear-border pb-6">
      <div class="space-y-2">
        <h1 class="flex items-center gap-3 text-[22px] font-bold uppercase tracking-tight text-linear-text">
          <span class="text-linear-green">//</span>
          Completed
        </h1>
        <p v-if="customer" class="text-xs font-medium uppercase tracking-wide text-linear-blue">
          Work finished for {{ customer.name }}.
        </p>
        <p v-else class="text-xs font-medium uppercase tracking-wide text-linear-blue">
          Request a one-time link to open your calendar.
        </p>
      </div>

      <BaseButton
          v-if="customer && isCustomerAuthenticated"
          type="button"
          @click="signOut"
      >
        Sign out
      </BaseButton>
    </header>

    <p v-if="loading" class="text-xs uppercase tracking-wide text-linear-secondary">Loading tasks.</p>
    <p v-else-if="error" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ error }}</p>

    <TaskCalendar v-else-if="customer" :tasks="calendarTasks" />

    <form
        v-else
        class="max-w-md space-y-4 border border-linear-border bg-linear-surface p-6"
        @submit.prevent="submitRequest"
    >
      <BaseInput
          id="customer-access-email"
          v-model="email"
          type="email"
          label="Email"
          autocomplete="email"
          required
      />
      <p v-if="notice" class="text-xs uppercase tracking-wide text-linear-green">{{ notice }}</p>
      <BaseButton type="submit" :disabled="requesting || !email.trim()">
        {{ requesting ? 'Sending…' : 'Send me a link' }}
      </BaseButton>
    </form>
  </div>
</template>
