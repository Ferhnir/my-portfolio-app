<script setup lang="ts">
import { computed } from 'vue'
import { formatMinutes, formatMoney } from '@/types/completedTask'
import type { CalendarTask } from '@/types/completedTask'

const props = defineProps<{
    open: boolean
    task: CalendarTask | null
    editable?: boolean
    pending?: boolean
    clientName?: string | null
    dateLabel?: string | null
}>()

const emit = defineEmits<{
    close: []
    edit: [task: CalendarTask]
    toggleComplete: [task: CalendarTask]
}>()

const workLabel = computed(() => (props.task?.isComplete ? 'Completed' : 'Active'))

const workClass = computed(() => (props.task?.isComplete ? 'text-linear-secondary' : 'text-linear-text'))

const paymentLabel = computed(() => {
    if (!props.task) {
        return '—'
    }

    if (props.task.status === 'paid') {
        return 'Paid'
    }

    if (props.task.status === 'partial') {
        return 'Partly paid'
    }

    return 'Unpaid'
})

const paymentClass = computed(() => {
    if (props.task?.status === 'paid') {
        return 'text-linear-green'
    }

    if (props.task?.status === 'partial') {
        return 'text-linear-blue'
    }

    return 'text-linear-red'
})

function rateLabel() {
    if (!props.task?.hourlyRate) {
        return '—'
    }

    if (props.task.currency) {
        return `${formatMoney(Number(props.task.hourlyRate), props.task.currency)} / h`
    }

    return `${props.task.hourlyRate} / h`
}

function valueLabel() {
    if (!props.task?.value || !props.task.currency) {
        return '—'
    }

    return formatMoney(Number(props.task.value), props.task.currency)
}

function close() {
    emit('close')
}

function edit() {
    if (!props.task) {
        return
    }

    emit('edit', props.task)
}

function toggleComplete() {
    if (!props.task || !props.editable || props.pending) {
        return
    }

    emit('toggleComplete', props.task)
}
</script>

<template>
  <Teleport to="body">
    <div
        v-if="open && task"
        class="fixed inset-0 z-[80] flex items-center justify-center bg-black/70 px-4 py-8"
        @click.self="close"
    >
      <div
          role="dialog"
          aria-modal="true"
          aria-labelledby="view-task-title"
          class="flex max-h-full w-full max-w-6xl flex-col overflow-hidden rounded-xl border border-linear-border bg-linear-surface"
      >
        <div class="flex items-start justify-between gap-4 border-b border-linear-border px-6 py-5">
          <div class="flex min-w-0 items-start gap-3">
            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-linear-green/15 text-sm text-linear-green">
              <FontAwesomeIcon :icon="['fas', 'file-lines']" />
            </div>
            <div class="min-w-0 space-y-1">
              <h2 id="view-task-title" class="truncate text-sm font-bold uppercase tracking-widest text-linear-text">
                {{ task.title }}
              </h2>
              <p class="text-xs text-linear-secondary">
                {{ dateLabel || 'Selected day' }}
                <span v-if="clientName"> · {{ clientName }}</span>
              </p>
            </div>
          </div>
          <button
              type="button"
              class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-base leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
              aria-label="Close"
              @click="close"
          >
            ×
          </button>
        </div>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-linear-border bg-linear-field px-4 py-3">
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Length</p>
              <p class="mt-1 text-sm font-bold tabular-nums text-linear-text">
                {{ task.minutes ? formatMinutes(task.minutes) : '—' }}
              </p>
            </div>
            <div class="rounded-xl border border-linear-border bg-linear-field px-4 py-3">
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Rate / hour</p>
              <p class="mt-1 text-sm font-bold tabular-nums text-linear-text">{{ rateLabel() }}</p>
            </div>
            <div class="rounded-xl border border-linear-border bg-linear-field px-4 py-3">
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Total value</p>
              <p class="mt-1 text-sm font-bold tabular-nums text-linear-green">{{ valueLabel() }}</p>
            </div>
            <div class="rounded-xl border border-linear-border bg-linear-field px-4 py-3">
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Payment</p>
              <p class="mt-1 text-sm font-bold uppercase tracking-wide" :class="paymentClass">{{ paymentLabel }}</p>
            </div>
          </div>

          <div class="flex items-center justify-between gap-4 rounded-xl border border-linear-border bg-linear-field px-4 py-3">
            <div class="space-y-1">
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Task status</p>
              <p class="text-sm font-bold uppercase tracking-wide" :class="workClass">{{ workLabel }}</p>
            </div>
            <label
                v-if="editable"
                class="relative inline-flex cursor-pointer items-center"
                :title="task.isComplete ? 'Mark as active' : 'Mark as complete'"
            >
              <input
                  type="checkbox"
                  class="peer sr-only"
                  :checked="Boolean(task.isComplete)"
                  :disabled="pending"
                  @change="toggleComplete"
              >
              <span class="h-5 w-9 rounded-full border border-linear-border bg-linear-surface transition-colors peer-checked:border-linear-green peer-checked:bg-linear-green/30 peer-disabled:opacity-50 after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-linear-secondary after:transition-transform peer-checked:after:translate-x-4 peer-checked:after:bg-linear-green" />
            </label>
          </div>

          <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <div
                class="flex min-h-56 flex-col space-y-2"
                :class="editable ? 'md:col-span-2' : 'md:col-span-4'"
            >
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Description</p>
              <div class="min-h-0 flex-1 rounded-xl border border-linear-border bg-linear-field px-4 py-4">
                <p class="whitespace-pre-wrap text-sm leading-relaxed text-linear-text">
                  {{ task.description?.trim() || 'No description for this task.' }}
                </p>
              </div>
            </div>
            <div
                v-if="editable"
                class="flex min-h-56 flex-col space-y-2 md:col-span-2"
            >
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Notes</p>
              <div class="min-h-0 flex-1 rounded-xl border border-linear-border bg-linear-field px-4 py-4">
                <p class="whitespace-pre-wrap text-sm leading-relaxed text-linear-text">
                  {{ task.notes?.trim() || 'No notes for this task.' }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-linear-border px-6 py-4">
          <button
              type="button"
              class="cursor-pointer rounded-md border border-linear-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-linear-text transition-colors hover:border-linear-border-hover"
              @click="close"
          >
            Close
          </button>
          <button
              v-if="editable"
              type="button"
              class="inline-flex cursor-pointer items-center gap-2 rounded-md bg-linear-green px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-linear-base hover:brightness-90"
              @click="edit"
          >
            <FontAwesomeIcon :icon="['fas', 'pen']" />
            Edit task
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
