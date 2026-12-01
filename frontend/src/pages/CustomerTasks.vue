<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { ApiError } from '@/api/client'
import TaskCalendar from '@/components/TaskCalendar.vue'
import { useCompletedTasks } from '@/composables/useCompletedTasks'
import type { CalendarTask, SharedCustomer } from '@/types/completedTask'

const route = useRoute()
const { openShare } = useCompletedTasks()
const customer = ref<SharedCustomer | null>(null)
const loading = ref(true)
const error = ref('')

const calendarTasks = computed<CalendarTask[]>(() => (customer.value?.tasks || []).map((task, index) => ({
    key: `${index}-${task.completed_on || 'none'}`,
    title: task.title,
    notes: task.notes,
    minutes: task.minutes,
    completedOn: task.completed_on,
})))

onMounted(async () => {
    const token = String(route.params.token || '')

    try {
        customer.value = await openShare(token)
    } catch (reason) {
        error.value = reason instanceof ApiError && reason.status === 404
            ? 'This link is not valid.'
            : 'Could not open these tasks.'
    } finally {
        loading.value = false
    }
})
</script>

<template>
  <div class="mx-auto max-w-7xl space-y-8 p-8">
    <header class="space-y-2 border-b border-linear-border pb-6">
      <h1 class="flex items-center gap-3 text-[22px] font-bold uppercase tracking-tight text-linear-text">
        <span class="text-linear-green">//</span>
        Completed
      </h1>
      <p v-if="customer" class="text-xs font-medium uppercase tracking-wide text-linear-blue">
        Work finished for {{ customer.name }}.
      </p>
    </header>

    <p v-if="loading" class="text-xs uppercase tracking-wide text-linear-secondary">Loading tasks.</p>
    <p v-else-if="error" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ error }}</p>
    <TaskCalendar v-else-if="customer" :tasks="calendarTasks" />
  </div>
</template>
