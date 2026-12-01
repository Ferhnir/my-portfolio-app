<script setup lang="ts">
import { inject, onMounted, onUnmounted, ref, watch } from 'vue'
import BaseInput from '@/components/BaseInput.vue'
import CurrencySelect from '@/components/CurrencySelect.vue'
import { taskDayActionsKey } from '@/components/taskDayActions'
import { formatMinutes, formatMoney, taskDurations } from '@/types/completedTask'
import type { CalendarTask } from '@/types/completedTask'

const props = defineProps<{
    task: CalendarTask | null
    revision: number
    pending?: boolean
    defaultRate?: string | null
    defaultCurrency?: string | null
}>()

const emit = defineEmits<{
    save: [payload: { title: string, notes: string, minutes: number, hourlyRate: string, currency: string }]
    remove: []
}>()

const dayActions = inject(taskDayActionsKey, null)

const title = ref('')
const notes = ref('')
const minutes = ref('')
const rate = ref('')
const currency = ref('')
const rateOpen = ref(false)
const rateDraft = ref('')
const rateError = ref('')

function text(value: string | null | undefined) {
    return value ?? ''
}

function fill() {
    const task = props.task
    title.value = task?.title ?? ''
    notes.value = task?.notes ?? ''
    minutes.value = task?.minutes ? String(task.minutes) : ''
    rate.value = text(task?.hourlyRate ?? props.defaultRate)
    currency.value = text(task?.currency ?? props.defaultCurrency)
}

watch(() => props.task?.key ?? `new-${props.revision}`, fill, { immediate: true })

watch([() => props.defaultRate, () => props.defaultCurrency], ([nextRate, nextCurrency], [previousRate, previousCurrency]) => {
    if (props.task) {
        return
    }

    if (rate.value === text(previousRate)) {
        rate.value = text(nextRate)
    }

    if (currency.value === text(previousCurrency)) {
        currency.value = text(nextCurrency)
    }
})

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
        return 'border-linear-green text-linear-green'
    }

    if (task.status === 'partial') {
        return 'border-[#ff8c1a] text-[#ff8c1a]'
    }

    return 'border-linear-red text-linear-red'
}

function rateLabel() {
    const value = rate.value.trim()

    if (value === '' || Number.isNaN(Number(value))) {
        return '—'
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

function submit() {
    emit('save', {
        title: title.value,
        notes: notes.value,
        minutes: Number(minutes.value),
        hourlyRate: rate.value.trim(),
        currency: currency.value,
    })
}

function publishActions() {
    if (!dayActions) {
        return
    }

    dayActions.value = {
        label: props.task ? 'Save task' : 'Add task',
        canSave: title.value.trim() !== '' && minutes.value !== '' && rate.value.trim() !== '' && currency.value !== '',
        pending: Boolean(props.pending),
        draft: props.task ? null : { title: title.value, minutes: minutes.value },
        rateOpen: rateOpen.value,
        rateDraft: rateDraft.value,
        rateError: rateError.value,
        setRateDraft: (value: string) => {
            rateDraft.value = value
        },
        closeRate,
        applyRate,
        submit,
        remove: () => emit('remove'),
    }
}

watch([title, minutes, rate, currency, rateOpen, rateDraft, rateError, () => props.task, () => props.pending], publishActions)
onMounted(publishActions)
onUnmounted(() => {
    if (dayActions) {
        dayActions.value = null
    }
})
</script>

<template>
  <form class="space-y-4" @submit.prevent="submit">
    <div class="flex items-center justify-between gap-3">
      <p class="min-w-0 truncate text-[11px] font-bold uppercase tracking-widest text-linear-red">{{ title.trim() || (task ? 'Task' : 'Add a task') }}</p>
      <span
          v-if="task"
          class="shrink-0 rounded-full border px-3 py-1 text-[10px] font-bold uppercase tracking-widest"
          :class="paymentClass(task)"
      >
        {{ paymentLabel(task) }}
      </span>
    </div>
    <label class="block space-y-2" for="detail-title">
      <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Title</span>
      <BaseInput id="detail-title" v-model="title" name="title" required placeholder="What you finished" />
    </label>
    <label class="block space-y-2" for="detail-notes">
      <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Notes</span>
      <BaseInput id="detail-notes" v-model="notes" name="notes" multiline placeholder="What the customer should know" />
    </label>
    <div class="grid gap-4 sm:grid-cols-2">
      <label class="block space-y-2" for="detail-minutes">
        <span class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Length</span>
        <select
            id="detail-minutes"
            v-model="minutes"
            name="minutes"
            required
            class="w-full cursor-pointer rounded-md border border-linear-border bg-linear-field px-3 py-2 text-xs font-cyber-display uppercase tracking-wide text-linear-text outline-none focus:border-linear-border-hover"
        >
          <option value="" disabled>30 min to 12 h</option>
          <option v-for="option in taskDurations" :key="option" :value="String(option)">
            {{ formatMinutes(option) }}
          </option>
        </select>
      </label>
      <div class="space-y-2">
        <p class="text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Rate per hour</p>
        <div class="flex items-center justify-between gap-2 rounded-md border border-linear-border bg-linear-field px-3 py-2">
          <p class="min-w-0 truncate text-xs font-bold tabular-nums text-linear-text">{{ rateLabel() }}</p>
          <button
              type="button"
              class="shrink-0 cursor-pointer text-[11px] font-bold uppercase tracking-widest text-linear-green"
              @click="openRate"
          >
            Change
          </button>
        </div>
      </div>
    </div>
    <div class="block space-y-2">
      <span id="detail-currency-label" class="block text-[11px] font-bold uppercase tracking-widest text-linear-secondary">Currency</span>
      <CurrencySelect labelled-by="detail-currency-label" v-model="currency" />
    </div>
  </form>
</template>
