<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import { formatMinutes, formatMoney, taskDurations } from '@/types/completedTask'
import type { CalendarTask } from '@/types/completedTask'

const props = defineProps<{
    open: boolean
    task?: CalendarTask | null
    pending?: boolean
    error?: string
    defaultRate?: string | null
    defaultCurrency?: string | null
    clientName?: string | null
    clientEmail?: string | null
    dateLabel?: string | null
    dayMinutes?: number
    dayAmount?: string | null
    dayTaskCount?: number
}>()

const emit = defineEmits<{
    close: []
    save: [payload: { title: string, description: string, notes: string, minutes: number, hourlyRate: string, currency: string, isComplete: boolean }]
}>()

const title = ref('')
const description = ref('')
const notes = ref('')
const minutes = ref('')
const rate = ref('')
const isComplete = ref(false)
const rateOpen = ref(false)
const rateDraft = ref('')
const rateError = ref('')

const editing = computed(() => Boolean(props.task?.id || props.task?.key))
const currency = computed(() => text(props.defaultCurrency || props.task?.currency))

function text(value: string | null | undefined) {
    return value ?? ''
}

function fill() {
    title.value = props.task?.title ?? ''
    description.value = props.task?.description ?? ''
    notes.value = props.task?.notes ?? ''
    minutes.value = props.task?.minutes ? String(props.task.minutes) : ''
    rate.value = text(props.task?.hourlyRate ?? props.defaultRate)
    isComplete.value = Boolean(props.task?.isComplete)
    rateOpen.value = false
    rateError.value = ''
}

watch(() => props.open, (open) => {
    if (open) {
        fill()
    }
})

watch([() => props.task?.key, () => props.defaultRate, () => props.defaultCurrency], () => {
    if (props.open) {
        fill()
    }
})

const canSave = computed(() => (
    title.value.trim() !== ''
    && minutes.value !== ''
    && rate.value.trim() !== ''
    && currency.value !== ''
))

function rateLabel() {
    const value = rate.value.trim()

    if (value === '' || Number.isNaN(Number(value))) {
        return 'Set hourly rate'
    }

    if (currency.value !== '') {
        return `${formatMoney(Number(value), currency.value)} / h`
    }

    return `${value} / h`
}

function openRate() {
    rateDraft.value = text(rate.value)
    rateError.value = ''
    rateOpen.value = true
}

function closeRate() {
    rateOpen.value = false
}

function applyRate() {
    const raw = rateDraft.value.trim().replace(',', '.')

    if (!/^\d+(\.\d{1,2})?$/.test(raw) || Number(raw) > 999999.99) {
        rateError.value = 'Enter an hourly rate.'
        return
    }

    rate.value = raw
    rateOpen.value = false
}

function close() {
    if (props.pending) {
        return
    }

    emit('close')
}

function submit() {
    if (!canSave.value || props.pending) {
        return
    }

    emit('save', {
        title: title.value,
        description: description.value,
        notes: notes.value,
        minutes: Number(minutes.value),
        hourlyRate: rate.value.trim(),
        currency: currency.value,
        isComplete: isComplete.value,
    })
}

function paymentLabel(task: CalendarTask) {
    if (task.status === 'paid') {
        return 'Paid'
    }

    if (task.status === 'partial') {
        return 'Partly paid'
    }

    return 'Unpaid'
}

function paymentClass(task: CalendarTask) {
    if (task.status === 'paid') {
        return 'text-linear-green'
    }

    if (task.status === 'partial') {
        return 'text-linear-blue'
    }

    return 'text-linear-red'
}

function taskValueLabel(task: CalendarTask) {
    if (!task.value || !task.currency) {
        return '—'
    }

    return formatMoney(Number(task.value), task.currency)
}

const clientRateLabel = computed(() => {
    const value = text(props.defaultRate)

    if (value === '' || Number.isNaN(Number(value))) {
        return '—'
    }

    if (currency.value !== '') {
        return `${formatMoney(Number(value), currency.value)} / h`
    }

    return `${value} / h`
})
</script>

<template>
  <Teleport to="body">
    <div
        v-if="open"
        class="fixed inset-0 z-[80] flex items-center justify-center bg-black/70 px-4 py-8"
        @click.self="close"
    >
      <div
          role="dialog"
          aria-modal="true"
          aria-labelledby="create-task-title"
          class="flex max-h-full w-full max-w-4xl overflow-hidden rounded-xl border border-linear-green/70 bg-linear-surface shadow-[0_0_40px_rgba(140,255,0,0.08)]"
      >
        <aside class="relative hidden w-[42%] shrink-0 overflow-hidden border-r border-linear-border bg-[#071018] p-8 md:flex md:flex-col">
          <div
              class="pointer-events-none absolute inset-0 opacity-40"
              style="background:
                radial-gradient(ellipse at 30% 20%, rgba(140,255,0,0.18), transparent 55%),
                linear-gradient(160deg, rgba(140,255,0,0.08), transparent 45%),
                repeating-linear-gradient(0deg, transparent, transparent 11px, rgba(140,255,0,0.05) 12px),
                repeating-linear-gradient(90deg, transparent, transparent 11px, rgba(140,255,0,0.05) 12px);"
          />
          <div class="relative flex min-h-0 flex-1 flex-col justify-between gap-8">
            <div class="space-y-5">
              <div class="flex h-14 w-14 items-center justify-center rounded-2xl border border-linear-green/40 bg-linear-green/10 text-2xl text-linear-green">
                <FontAwesomeIcon :icon="['fas', editing ? 'pen' : 'clipboard-list']" />
              </div>
              <div class="space-y-2">
                <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Client</p>
                <p class="text-lg font-bold leading-snug text-linear-text">{{ clientName || 'No client selected' }}</p>
                <p class="text-xs" :class="clientEmail ? 'text-linear-blue' : 'text-linear-muted'">
                  {{ clientEmail || 'No email on file' }}
                </p>
                <p class="text-xs text-linear-secondary">
                  Default rate
                  <span class="font-bold tabular-nums text-linear-green">{{ clientRateLabel }}</span>
                </p>
              </div>
            </div>

            <div class="space-y-4">
              <div class="space-y-1">
                <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Today summary</p>
                <p class="text-sm font-bold text-linear-text">{{ dateLabel || '—' }}</p>
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-linear-border/80 bg-black/20 px-3 py-3">
                  <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Day time</p>
                  <p class="mt-1 text-sm font-bold tabular-nums text-linear-text">
                    {{ dayMinutes && dayMinutes > 0 ? formatMinutes(dayMinutes) : '—' }}
                  </p>
                </div>
                <div class="rounded-xl border border-linear-border/80 bg-black/20 px-3 py-3">
                  <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Day value</p>
                  <p class="mt-1 text-sm font-bold tabular-nums text-linear-text">{{ dayAmount || '—' }}</p>
                </div>
              </div>

              <p class="text-xs text-linear-secondary">
                {{ dayTaskCount ?? 0 }} task{{ (dayTaskCount ?? 0) === 1 ? '' : 's' }} on this day
              </p>

              <div
                  v-if="editing && task"
                  class="space-y-2 rounded-xl border border-linear-border/80 bg-black/20 px-3 py-3"
              >
                <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">This task</p>
                <div class="flex items-center justify-between gap-3">
                  <span class="text-xs font-bold uppercase tracking-wide" :class="paymentClass(task)">
                    {{ paymentLabel(task) }}
                  </span>
                  <span class="text-xs font-bold tabular-nums text-linear-green">{{ taskValueLabel(task) }}</span>
                </div>
              </div>
            </div>
          </div>
        </aside>

        <form class="flex min-h-0 min-w-0 flex-1 flex-col" @submit.prevent="submit">
          <div class="flex items-start justify-between gap-4 border-b border-linear-border px-6 py-5">
            <div class="flex items-start gap-3">
              <div class="mt-0.5 flex h-9 w-9 items-center justify-center rounded-full bg-linear-green text-sm text-linear-base">
                <FontAwesomeIcon :icon="['fas', editing ? 'pen' : 'clipboard-list']" />
              </div>
              <div class="space-y-1">
                <h2 id="create-task-title" class="text-sm font-bold uppercase tracking-widest text-linear-text">
                  {{ editing ? 'Edit task' : 'Create new task' }}
                </h2>
                <p class="text-xs text-linear-secondary">
                  {{ editing ? 'Update this task for the selected day.' : 'Add a new task to your list.' }}
                </p>
              </div>
            </div>
            <button
                type="button"
                class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-sm leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
                aria-label="Close"
                :disabled="pending"
                @click="close"
            >
              ×
            </button>
          </div>

          <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
            <label class="block space-y-2" for="create-task-title-field">
              <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">
                Title <span class="text-linear-red">*</span>
              </span>
              <BaseInput
                  id="create-task-title-field"
                  v-model="title"
                  name="title"
                  required
                  plain
                  placeholder="Enter task title..."
              />
            </label>

            <label class="block space-y-2" for="create-task-description">
              <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Description</span>
              <BaseInput
                  id="create-task-description"
                  v-model="description"
                  name="description"
                  multiline
                  placeholder="Add detailed description or requirements..."
              />
            </label>

            <label class="block space-y-2" for="create-task-notes">
              <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Notes</span>
              <BaseInput
                  id="create-task-notes"
                  v-model="notes"
                  name="notes"
                  plain
                  placeholder="Private note for yourself..."
              />
            </label>

            <div class="flex items-center justify-between gap-4 rounded-xl border border-linear-border bg-linear-field px-4 py-3">
              <div class="space-y-1">
                <p class="text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Mark as complete</p>
                <p class="text-xs text-linear-muted">{{ isComplete ? 'Completed' : 'Active' }}</p>
              </div>
              <label class="relative inline-flex cursor-pointer items-center">
                <input v-model="isComplete" type="checkbox" class="peer sr-only">
                <span class="h-5 w-9 rounded-full border border-linear-border bg-linear-surface transition-colors peer-checked:border-linear-green peer-checked:bg-linear-green/30 after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-linear-secondary after:transition-transform peer-checked:after:translate-x-4 peer-checked:after:bg-linear-green" />
              </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <label class="block space-y-2" for="create-task-minutes">
                <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Length</span>
                <div class="relative">
                  <FontAwesomeIcon
                      :icon="['fas', 'clock']"
                      class="pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-xs text-linear-muted"
                  />
                  <select
                      id="create-task-minutes"
                      v-model="minutes"
                      name="minutes"
                      required
                      class="w-full cursor-pointer rounded-md border border-linear-border bg-linear-field py-2 pr-9 pl-9 text-xs font-cyber-display uppercase tracking-wide text-linear-text outline-none focus:border-linear-border-hover"
                  >
                    <option value="" disabled>Select time</option>
                    <option v-for="option in taskDurations" :key="option" :value="String(option)">
                      {{ formatMinutes(option) }}
                    </option>
                  </select>
                </div>
              </label>

              <div class="space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Rate per hour</p>
                <button
                    type="button"
                    class="flex w-full cursor-pointer items-center gap-3 rounded-md border border-linear-border bg-linear-field px-3 py-2 text-left hover:border-linear-border-hover"
                    @click="openRate"
                >
                  <FontAwesomeIcon :icon="['fas', 'bolt']" class="text-xs text-linear-muted" />
                  <span class="min-w-0 truncate text-xs font-bold tabular-nums text-linear-text">{{ rateLabel() }}</span>
                </button>
              </div>
            </div>

            <p v-if="error" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ error }}</p>
          </div>

          <div class="flex flex-wrap items-center justify-end gap-3 border-t border-linear-border px-6 py-4">
            <button
                type="button"
                class="cursor-pointer rounded-md border border-linear-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-linear-text transition-colors hover:border-linear-border-hover"
                :disabled="pending"
                @click="close"
            >
              Cancel
            </button>
            <button
                type="submit"
                class="inline-flex cursor-pointer items-center gap-2 rounded-md bg-linear-green px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-linear-base hover:brightness-90 disabled:pointer-events-none disabled:opacity-60"
                :disabled="pending || !canSave"
            >
              <FontAwesomeIcon :icon="['fas', 'floppy-disk']" />
              Save task
            </button>
          </div>
        </form>
      </div>
    </div>

    <div
        v-if="open && rateOpen"
        class="fixed inset-0 z-[90] flex items-center justify-center bg-black/60 px-6 py-8"
        @click.self="closeRate"
    >
      <form
          role="dialog"
          aria-modal="true"
          aria-labelledby="create-task-rate-title"
          class="w-full max-w-sm space-y-4 rounded-md border border-linear-border bg-linear-surface p-6"
          @submit.prevent="applyRate"
      >
        <div class="flex items-start justify-between gap-4">
          <h2 id="create-task-rate-title" class="text-sm font-bold uppercase tracking-widest text-linear-text">Rate per hour</h2>
          <button
              type="button"
              class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-sm leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
              aria-label="Close"
              @click="closeRate"
          >
            ×
          </button>
        </div>
        <label class="block space-y-2" for="create-task-rate">
          <span class="sr-only">Rate per hour</span>
          <BaseInput
              id="create-task-rate"
              v-model="rateDraft"
              name="hourly_rate"
              type="text"
              required
              placeholder="150.00"
              autocomplete="off"
          />
        </label>
        <p v-if="rateError" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ rateError }}</p>
        <BaseButton type="submit" :disabled="rateDraft.trim() === ''">Set rate</BaseButton>
      </form>
    </div>
  </Teleport>
</template>
