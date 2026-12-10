<script setup lang="ts">
import { computed, nextTick, onUnmounted, provide, ref, watch } from 'vue'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import { taskDayActionsKey } from '@/components/taskDayActions'
import type { TaskDayActions } from '@/components/taskDayActions'
import { formatMinutes, formatMoney } from '@/types/completedTask'
import type { CalendarTask } from '@/types/completedTask'

const props = defineProps<{
    tasks: CalendarTask[]
}>()

const emit = defineEmits<{
    remove: [key: string]
}>()

const dayActions = ref<TaskDayActions | null>(null)
const draggingKey = ref<string | null>(null)
const dropActive = ref(false)
const draftRow = ref<HTMLButtonElement | null>(null)
provide(taskDayActionsKey, dayActions)

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
const today = new Date()
const year = ref(today.getFullYear())
const month = ref(today.getMonth())
const selected = ref<string | null>(null)
const activeKey = ref<string | null>(null)

const monthLabel = computed(() => new Date(year.value, month.value, 1).toLocaleString('en-US', {
    month: 'long',
    year: 'numeric',
}))

const todayKey = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`

const tasksByDay = computed(() => {
    const days = new Map<string, CalendarTask[]>()

    for (const task of props.tasks) {
        if (!task.completedOn) {
            continue
        }

        const list = days.get(task.completedOn) ?? []
        list.push(task)
        days.set(task.completedOn, list)
    }

    return days
})

const cells = computed(() => {
    const count = new Date(year.value, month.value + 1, 0).getDate()
    const leading = (new Date(year.value, month.value, 1).getDay() + 6) % 7
    const blanks = Array.from({ length: leading }, () => null)
    const days = Array.from({ length: count }, (_, index) => {
        const day = index + 1
        const date = `${year.value}-${pad(month.value + 1)}-${pad(day)}`

        const dayTasks = tasksByDay.value.get(date) ?? []
        const minutes = dayTasks.reduce((total, task) => total + (task.minutes || 0), 0)

        return {
            day,
            date,
            count: dayTasks.length,
            minutes,
            time: minutes > 0 ? formatMinutes(minutes) : '',
            amount: moneyFor(dayTasks),
            paidCount: dayTasks.filter((task) => task.status === 'paid').length,
            partialCount: dayTasks.filter((task) => task.status === 'partial').length,
        }
    })

    return [...blanks, ...days]
})

const selectedTasks = computed(() => selected.value ? tasksByDay.value.get(selected.value) ?? [] : [])

const activeTask = computed(() => selectedTasks.value.find((task) => task.key === activeKey.value) ?? null)

const dayMinutes = computed(() => selectedTasks.value.reduce((total, task) => total + (task.minutes || 0), 0))

const dayAmount = computed(() => moneyFor(selectedTasks.value))

const selectedLabel = computed(() => {
    if (!selected.value) {
        return ''
    }

    return new Date(`${selected.value}T00:00:00`).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    })
})

function pad(value: number) {
    return String(value).padStart(2, '0')
}

function dayLabel(cell: { day: number, count: number, time: string, amount: string, paidCount: number, partialCount: number }) {
    const parts = [`${cell.day} ${monthLabel.value}`, `${cell.count} tasks`]

    if (cell.time) {
        parts.push(cell.time)
    }

    if (cell.amount) {
        parts.push(cell.amount)
    }

    if (cell.paidCount > 0) {
        parts.push(`${cell.paidCount} paid`)
    }

    if (cell.partialCount > 0) {
        parts.push(`${cell.partialCount} partly paid`)
    }

    return parts.join(', ')
}

function moneyFor(tasks: CalendarTask[]) {
    const groups = new Map<string, number>()

    for (const task of tasks) {
        if (!task.value || !task.currency) {
            continue
        }

        groups.set(task.currency, (groups.get(task.currency) ?? 0) + Number(task.value))
    }

    return [...groups.entries()].map(([currency, amount]) => formatMoney(amount, currency)).join(' · ')
}

function shiftMonth(offset: number) {
    const next = new Date(year.value, month.value + offset, 1)
    year.value = next.getFullYear()
    month.value = next.getMonth()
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

function statusClass(task: CalendarTask) {
    if (task.status === 'paid') {
        return 'text-linear-green'
    }

    if (task.status === 'partial') {
        return 'text-linear-blue'
    }

    return 'text-linear-red'
}

function openDay(date: string) {
    selected.value = date
    const tasks = tasksByDay.value.get(date) ?? []
    activeKey.value = tasks[0]?.key ?? null
}

const draftTitle = computed(() => dayActions.value?.draft?.title.trim() ?? '')

const draftLength = computed(() => {
    const minutes = Number(dayActions.value?.draft?.minutes)

    if (!Number.isInteger(minutes) || minutes <= 0) {
        return '—'
    }

    return formatMinutes(minutes)
})

watch(activeKey, (key) => {
    if (key !== 'new') {
        return
    }

    void nextTick(() => draftRow.value?.scrollIntoView({ block: 'nearest' }))
})

watch(selectedTasks, (tasks, previous) => {
    if (!selected.value) {
        return
    }

    if (activeKey.value === 'new') {
        const known = new Set((previous ?? []).map((task) => task.key))
        const created = [...tasks].reverse().find((task) => !known.has(task.key))

        if (created) {
            activeKey.value = created.key
        }

        return
    }

    if (activeKey.value && tasks.some((task) => task.key === activeKey.value)) {
        return
    }

    activeKey.value = tasks[0]?.key ?? null
})

function closeDay() {
    selected.value = null
}

function onRemove(key: string) {
    emit('remove', key)
}

function onDragStart(key: string, event: DragEvent) {
    draggingKey.value = key
    event.dataTransfer?.setData('text/plain', key)

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move'
    }
}

function onDragEnd() {
    draggingKey.value = null
    dropActive.value = false
}

function onDragOver(event: DragEvent) {
    if (!draggingKey.value) {
        return
    }

    event.preventDefault()

    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move'
    }
}

function onDragLeave(event: DragEvent) {
    const next = event.relatedTarget
    const current = event.currentTarget

    if (current instanceof Node && next instanceof Node && current.contains(next)) {
        return
    }

    dropActive.value = false
}

function onDrop(event: DragEvent) {
    event.preventDefault()
    const key = event.dataTransfer?.getData('text/plain') || draggingKey.value
    draggingKey.value = null
    dropActive.value = false

    if (key) {
        onRemove(key)
    }
}

function onKey(event: KeyboardEvent) {
    if (event.key !== 'Escape') {
        return
    }

    if (dayActions.value?.rateOpen) {
        dayActions.value.closeRate()
        return
    }

    closeDay()
}

watch(() => dayActions.value?.rateOpen, (open) => {
    if (!open) {
        return
    }

    void nextTick(() => document.getElementById('detail-rate')?.focus())
})

watch(selected, (date) => {
    if (date) {
        window.addEventListener('keydown', onKey)
    } else {
        window.removeEventListener('keydown', onKey)
    }
})

onUnmounted(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <section class="w-full space-y-4 rounded-md border border-linear-border bg-linear-surface p-4 sm:p-6">
    <div class="flex items-center justify-between gap-3">
      <button
          type="button"
          class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-md border border-linear-border bg-linear-field text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
          aria-label="Previous month"
          @click="shiftMonth(-1)"
      >
        <FontAwesomeIcon :icon="['fas', 'chevron-left']" />
      </button>
      <h2 class="text-sm font-bold uppercase tracking-widest text-linear-text">{{ monthLabel }}</h2>
      <button
          type="button"
          class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-md border border-linear-border bg-linear-field text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
          aria-label="Next month"
          @click="shiftMonth(1)"
      >
        <FontAwesomeIcon :icon="['fas', 'chevron-right']" />
      </button>
    </div>

    <div class="grid grid-cols-7 gap-1.5">
      <div
          v-for="weekday in weekdays"
          :key="weekday"
          class="px-1 py-1 text-center text-[10px] font-bold uppercase tracking-widest text-linear-muted"
      >
        {{ weekday }}
      </div>

      <template v-for="(cell, index) in cells" :key="cell?.date || `blank-${index}`">
        <div v-if="!cell" aria-hidden="true"></div>
        <button
            v-else
            type="button"
            class="flex min-h-16 cursor-pointer flex-col items-start justify-between rounded-md border bg-linear-field p-2 text-left transition-colors hover:border-linear-border-hover sm:min-h-20"
            :class="cell.date === todayKey ? 'border-linear-green' : 'border-linear-border'"
            :aria-current="cell.date === todayKey ? 'date' : undefined"
            :aria-label="dayLabel(cell)"
            @click="openDay(cell.date)"
        >
          <span class="text-[11px] font-bold text-linear-text">{{ cell.day }}</span>
          <span class="flex w-full flex-col items-start">
            <span v-if="cell.amount" class="max-w-full text-[11px] font-bold leading-tight tabular-nums text-linear-green">{{ cell.amount }}</span>
            <span v-if="cell.paidCount" class="text-[10px] font-bold uppercase leading-tight tracking-wide text-linear-green">{{ cell.paidCount }} paid</span>
            <span v-if="cell.partialCount" class="text-[10px] font-bold uppercase leading-tight tracking-wide text-linear-blue">{{ cell.partialCount }} partly paid</span>
            <span
                v-if="cell.time"
                class="max-w-full font-bold leading-tight tabular-nums"
                :class="cell.amount ? 'text-[10px] text-linear-secondary' : 'text-xs text-linear-green'"
            >
              {{ cell.time }}
            </span>
            <span
                class="font-bold tabular-nums"
                :class="cell.amount || cell.time ? 'text-[10px] text-linear-muted' : cell.count > 0 ? 'text-sm text-linear-green' : 'text-sm text-linear-muted'"
            >
              {{ cell.count }}
            </span>
          </span>
        </button>
      </template>
    </div>
  </section>

  <Teleport to="body">
    <div
        v-if="selected"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-6 py-8"
        @click.self="closeDay"
    >
      <div
          role="dialog"
          aria-modal="true"
          aria-labelledby="task-day-title"
          class="flex max-h-full w-full max-w-4xl flex-col overflow-hidden rounded-md border border-linear-border bg-linear-surface"
      >
        <div class="flex items-start justify-between gap-4 border-b border-linear-border px-6 py-4">
          <div class="space-y-1">
            <h2 id="task-day-title" class="text-sm font-bold uppercase tracking-widest text-linear-text">{{ selectedLabel }}</h2>
            <p class="text-xs font-bold uppercase tracking-wide text-linear-secondary">
              Total time: <span class="tabular-nums text-linear-green">{{ dayMinutes > 0 ? formatMinutes(dayMinutes) : '—' }}</span>
            </p>
            <p v-if="$slots.detail" class="text-xs font-bold uppercase tracking-wide text-linear-secondary">
              Total value: <span class="tabular-nums text-linear-green">{{ dayAmount || '—' }}</span>
            </p>
          </div>
          <button
              type="button"
              class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-sm leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
              aria-label="Close"
              @click="closeDay"
          >
            ×
          </button>
        </div>

        <div class="grid min-h-0 flex-1 md:grid-cols-[18rem_minmax(0,1fr)]">
          <div class="flex max-h-64 min-h-0 flex-col border-b border-linear-border md:max-h-none md:border-b-0 md:border-r">
            <div class="min-h-0 flex-1 space-y-1 overflow-y-auto p-3">
              <p v-if="selectedTasks.length === 0" class="px-2 py-3 text-xs uppercase tracking-wide text-linear-secondary">No tasks on this day.</p>
              <button
                  v-for="task in selectedTasks"
                  :key="task.key"
                  type="button"
                  class="flex w-full flex-col gap-1 rounded-md border px-3 py-2 text-left"
                  :class="[
                      activeKey === task.key ? 'border-linear-green bg-linear-field' : 'border-transparent hover:border-linear-border hover:bg-linear-field',
                      $slots.detail ? 'cursor-grab active:cursor-grabbing' : 'cursor-pointer',
                  ]"
                  :draggable="$slots.detail ? true : false"
                  @click="activeKey = task.key"
                  @dragstart="onDragStart(task.key, $event)"
                  @dragend="onDragEnd"
              >
                <span class="flex items-baseline justify-between gap-3">
                  <span class="truncate text-xs font-bold uppercase tracking-wide text-linear-text">{{ task.title }}</span>
                  <span
                      class="shrink-0 text-[10px] font-bold uppercase tracking-widest"
                      :class="statusClass(task)"
                  >
                    {{ paymentLabel(task) }}
                  </span>
                </span>
                <span class="text-[11px] uppercase tracking-wide text-linear-secondary">{{ task.minutes ? formatMinutes(task.minutes) : '—' }}</span>
              </button>
              <button
                  v-if="$slots.detail && activeKey === 'new'"
                  ref="draftRow"
                  type="button"
                  class="flex w-full cursor-pointer flex-col gap-1 rounded-md border border-linear-green bg-linear-field px-3 py-2 text-left"
              >
                <span
                    class="truncate text-xs font-bold uppercase tracking-wide"
                    :class="draftTitle ? 'text-linear-text' : 'text-linear-muted'"
                >
                  {{ draftTitle || '—' }}
                </span>
                <span class="text-[11px] uppercase tracking-wide text-linear-secondary">{{ draftLength }}</span>
              </button>
              <button
                  v-if="$slots.detail"
                  type="button"
                  class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-md border border-dashed border-linear-green px-3 py-3 text-[11px] font-bold uppercase tracking-widest text-linear-green hover:bg-linear-field"
                  :class="activeKey === 'new' ? 'bg-linear-field' : ''"
                  @click="activeKey = 'new'"
              >
                <FontAwesomeIcon :icon="['fas', 'plus']" />
                Add new task
              </button>
            </div>
            <div v-if="$slots.detail" class="shrink-0 border-t border-linear-border p-3">
              <div
                  class="flex min-h-16 w-full flex-col items-center justify-center gap-1 rounded-md border border-dashed px-3 py-3 text-linear-red"
                  :class="dropActive ? 'border-linear-red bg-linear-field' : 'border-linear-red/60'"
                  @dragover="onDragOver"
                  @dragenter.prevent="dropActive = true"
                  @dragleave="onDragLeave"
                  @drop="onDrop"
              >
                <span class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-widest">
                  <FontAwesomeIcon :icon="['fas', 'trash-can']" />
                  Delete task
                </span>
                <span class="text-[10px] uppercase tracking-wide">Drag and drop here to delete</span>
              </div>
            </div>
          </div>

          <div class="min-h-0 overflow-y-auto p-6">
            <slot name="detail" :task="activeTask" :adding="activeKey === 'new'" :date="selected" :remove="onRemove">
              <div v-if="activeTask" class="space-y-5">
                <fieldset class="rounded-md border border-linear-border px-3 pb-3">
                  <legend class="px-1 text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Title</legend>
                  <input
                      type="text"
                      class="w-full cursor-default bg-transparent text-sm font-bold uppercase tracking-wide text-linear-text outline-none disabled:opacity-100"
                      :value="activeTask.title"
                      disabled
                      readonly
                      aria-label="Title"
                  >
                </fieldset>

                <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-stretch gap-3">
                  <fieldset class="min-w-0 rounded-md border border-linear-border px-3 pb-3">
                    <legend class="px-1 text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Time</legend>
                    <input
                        type="text"
                        class="w-full cursor-default bg-transparent text-sm font-bold uppercase tracking-wide tabular-nums text-linear-green outline-none disabled:opacity-100"
                        :value="activeTask.minutes ? formatMinutes(activeTask.minutes) : '—'"
                        disabled
                        readonly
                        aria-label="Time"
                    >
                  </fieldset>
                  <span class="self-center text-sm font-bold text-linear-muted" aria-hidden="true">|</span>
                  <fieldset class="min-w-0 rounded-md border border-linear-border px-3 pb-3">
                    <legend class="px-1 text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Status</legend>
                    <input
                        type="text"
                        class="w-full cursor-default bg-transparent text-sm font-bold uppercase tracking-widest outline-none disabled:opacity-100"
                        :class="statusClass(activeTask)"
                        :value="paymentLabel(activeTask)"
                        disabled
                        readonly
                        aria-label="Status"
                    >
                  </fieldset>
                </div>

                <fieldset class="rounded-md border border-linear-border px-3 pb-3">
                  <legend class="px-1 text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Description</legend>
                  <textarea
                      class="w-full resize-none cursor-default bg-transparent text-sm leading-relaxed uppercase tracking-wide text-linear-secondary outline-none disabled:opacity-100"
                      :value="activeTask.notes || '—'"
                      rows="5"
                      disabled
                      readonly
                      aria-label="Description"
                  />
                </fieldset>
              </div>
              <p v-else class="text-xs uppercase tracking-wide text-linear-secondary">No tasks on this day.</p>
            </slot>
          </div>
        </div>

        <div v-if="$slots.detail && dayActions" class="shrink-0 border-t border-linear-border px-6 py-4">
          <BaseButton type="button" :disabled="dayActions.pending || !dayActions.canSave" @click="dayActions.submit()">
            {{ dayActions.label }}
          </BaseButton>
        </div>
      </div>
    </div>
  </Teleport>

  <Teleport to="body">
    <div
        v-if="dayActions?.rateOpen"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 px-6 py-8"
        @click.self="dayActions.closeRate()"
    >
      <form
          role="dialog"
          aria-modal="true"
          aria-labelledby="task-rate-title"
          class="w-full max-w-sm space-y-4 rounded-md border border-linear-border bg-linear-surface p-6"
          @submit.prevent="dayActions.applyRate()"
      >
        <div class="flex items-start justify-between gap-4">
          <h2 id="task-rate-title" class="text-sm font-bold uppercase tracking-widest text-linear-text">Rate per hour</h2>
          <button
              type="button"
              class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-sm leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
              aria-label="Close"
              @click="dayActions.closeRate()"
          >
            ×
          </button>
        </div>
        <label class="block space-y-2" for="detail-rate">
          <span class="sr-only">Rate per hour</span>
          <BaseInput
              id="detail-rate"
              :model-value="dayActions.rateDraft"
              name="hourly_rate"
              type="text"
              required
              placeholder="150.00"
              autocomplete="off"
              @update:model-value="dayActions.setRateDraft"
          />
        </label>
        <p v-if="dayActions.rateError" class="text-xs uppercase tracking-wide text-linear-red" role="alert">{{ dayActions.rateError }}</p>
        <BaseButton type="submit" :disabled="dayActions.rateDraft.trim() === ''">Set rate</BaseButton>
      </form>
    </div>
  </Teleport>
</template>
