<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue'
import CreateTaskModal from '@/components/CreateTaskModal.vue'
import ViewTaskModal from '@/components/ViewTaskModal.vue'
import { formatMinutes, formatMoney } from '@/types/completedTask'
import type { CalendarTask } from '@/types/completedTask'

const props = defineProps<{
    tasks: CalendarTask[]
    editable?: boolean
    pending?: boolean
    error?: string
    defaultRate?: string | null
    defaultCurrency?: string | null
    clientName?: string | null
    clientEmail?: string | null
}>()

const emit = defineEmits<{
    remove: [key: string]
    save: [payload: {
        title: string
        description: string
        notes: string
        minutes: number
        hourlyRate: string
        currency: string
        isComplete?: boolean
    }, date: string, task: CalendarTask | null]
}>()

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
const today = new Date()
const year = ref(today.getFullYear())
const month = ref(today.getMonth())
const selected = ref<string | null>(null)
const editorOpen = ref(false)
const editingTask = ref<CalendarTask | null>(null)
const viewingTask = ref<CalendarTask | null>(null)
const filter = ref<'all' | 'active' | 'completed'>('all')
const search = ref('')
const page = ref(1)
const pageSize = 5
const viewOpen = computed(() => viewingTask.value !== null)
const columnCount = computed(() => (props.editable ? 6 : 5))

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

const dayMinutes = computed(() => selectedTasks.value.reduce((total, task) => total + (task.minutes || 0), 0))

const dayAmount = computed(() => moneyFor(selectedTasks.value))

const activeCount = computed(() => selectedTasks.value.filter((task) => !task.isComplete).length)

const completedCount = computed(() => selectedTasks.value.filter((task) => Boolean(task.isComplete)).length)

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

const filteredTasks = computed(() => {
    const query = search.value.trim().toLowerCase()

    return selectedTasks.value.filter((task) => {
        if (filter.value === 'active' && task.isComplete) {
            return false
        }

        if (filter.value === 'completed' && !task.isComplete) {
            return false
        }

        if (!query) {
            return true
        }

        return `${task.title} ${task.description || ''} ${task.notes || ''}`.toLowerCase().includes(query)
    })
})

const pageCount = computed(() => Math.max(1, Math.ceil(filteredTasks.value.length / pageSize)))

const pagedTasks = computed(() => {
    const start = (page.value - 1) * pageSize
    return filteredTasks.value.slice(start, start + pageSize)
})

watch([filter, search, selected], () => {
    page.value = 1
})

watch(selectedTasks, (tasks) => {
    if (!viewingTask.value) {
        return
    }

    viewingTask.value = tasks.find((task) => task.key === viewingTask.value?.key) ?? null
})

watch(pageCount, (count) => {
    if (page.value > count) {
        page.value = count
    }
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

function workLabel(task: CalendarTask) {
    return task.isComplete ? 'Completed' : 'Active'
}

function statusDotClass(task: CalendarTask) {
    return task.isComplete ? 'bg-linear-muted' : 'bg-linear-green'
}

function statusTextClass(task: CalendarTask) {
    return task.isComplete ? 'text-linear-secondary' : 'text-linear-text'
}

function taskIcon(task: CalendarTask) {
    const icons = ['code', 'palette', 'file-lines', 'briefcase', 'terminal'] as const
    let hash = 0

    for (const char of task.title) {
        hash = (hash + char.charCodeAt(0)) % icons.length
    }

    return icons[hash]
}

function taskRate(task: CalendarTask) {
    if (!task.hourlyRate) {
        return '—'
    }

    if (task.currency) {
        return formatMoney(Number(task.hourlyRate), task.currency)
    }

    return task.hourlyRate
}

function taskValue(task: CalendarTask) {
    if (!task.value || !task.currency) {
        return '—'
    }

    return formatMoney(Number(task.value), task.currency)
}

function openDay(date: string) {
    selected.value = date
    filter.value = 'all'
    search.value = ''
    page.value = 1
    editorOpen.value = false
    editingTask.value = null
    viewingTask.value = null
}

function closeDay() {
    if (editorOpen.value || viewOpen.value) {
        return
    }

    selected.value = null
}

function openCreate() {
    viewingTask.value = null
    editingTask.value = null
    editorOpen.value = true
}

function openView(task: CalendarTask) {
    viewingTask.value = task
}

function closeView() {
    viewingTask.value = null
}

function openEdit(task: CalendarTask) {
    viewingTask.value = null
    editingTask.value = task
    editorOpen.value = true
}

function closeEditor() {
    editorOpen.value = false
    editingTask.value = null
}

function onSave(payload: { title: string, description: string, notes: string, minutes: number, hourlyRate: string, currency: string, isComplete?: boolean }) {
    if (!selected.value) {
        return
    }

    emit('save', payload, selected.value, editingTask.value)
}

function toggleComplete(task: CalendarTask) {
    if (!selected.value || !props.editable || !task.id) {
        return
    }

    emit('save', {
        title: task.title,
        description: task.description || '',
        notes: task.notes || '',
        minutes: task.minutes || 0,
        hourlyRate: text(task.hourlyRate),
        currency: text(task.currency),
        isComplete: !task.isComplete,
    }, selected.value, task)
}

function text(value: string | null | undefined) {
    return value ?? ''
}

function onRemove(task: CalendarTask) {
    emit('remove', task.key)
}

function onViewToggleComplete(task: CalendarTask) {
    toggleComplete(task)
}

function onKey(event: KeyboardEvent) {
    if (event.key !== 'Escape') {
        return
    }

    if (editorOpen.value) {
        closeEditor()
        return
    }

    if (viewOpen.value) {
        closeView()
        return
    }

    closeDay()
}

watch(selected, (date) => {
    if (date) {
        window.addEventListener('keydown', onKey)
    } else {
        window.removeEventListener('keydown', onKey)
    }
})

watch(() => props.pending, (pending, wasPending) => {
    if (wasPending && !pending && editorOpen.value && !props.error) {
        closeEditor()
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
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 px-4 py-6"
        @click.self="closeDay"
    >
      <div
          role="dialog"
          aria-modal="true"
          aria-labelledby="task-day-title"
          class="flex max-h-full w-full max-w-6xl flex-col overflow-hidden rounded-xl border border-linear-border bg-linear-surface"
      >
        <div class="relative overflow-hidden border-b border-linear-border bg-[#071018]">
          <div
              class="pointer-events-none absolute inset-0 opacity-40"
              style="background:
                radial-gradient(ellipse at 12% 20%, rgba(140,255,0,0.18), transparent 55%),
                linear-gradient(160deg, rgba(140,255,0,0.08), transparent 45%),
                repeating-linear-gradient(0deg, transparent, transparent 11px, rgba(140,255,0,0.05) 12px),
                repeating-linear-gradient(90deg, transparent, transparent 11px, rgba(140,255,0,0.05) 12px);"
          />
          <div class="relative flex flex-wrap items-center justify-between gap-4 px-6 py-5">
            <div class="space-y-1">
              <h2 id="task-day-title" class="text-lg font-bold uppercase tracking-widest text-linear-text">Task management</h2>
              <p class="text-xs text-linear-secondary">
                {{ selectedLabel }} · Create and manage your tasks.
              </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
              <button
                  v-if="editable"
                  type="button"
                  class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md bg-linear-green px-4 text-[11px] font-bold uppercase tracking-widest text-linear-base hover:brightness-90"
                  @click="openCreate"
              >
                <FontAwesomeIcon :icon="['fas', 'plus']" />
                Create new task
              </button>
              <button
                  type="button"
                  class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-md border border-linear-border text-base leading-none text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
                  aria-label="Close"
                  @click="closeDay"
              >
                ×
              </button>
            </div>
          </div>
        </div>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
          <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-linear-border bg-linear-field px-4 py-4">
              <div class="mb-3 flex h-9 w-9 items-center justify-center rounded-lg bg-linear-green/10 text-linear-green">
                <FontAwesomeIcon :icon="['fas', 'clock']" />
              </div>
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Total time</p>
              <p class="mt-1 text-xl font-bold tabular-nums text-linear-text">{{ dayMinutes > 0 ? formatMinutes(dayMinutes) : '—' }}</p>
            </div>
            <div class="rounded-xl border border-linear-border bg-linear-field px-4 py-4">
              <div class="mb-3 flex h-9 w-9 items-center justify-center rounded-lg bg-linear-green/10 text-linear-green">
                <FontAwesomeIcon :icon="['fas', 'bolt']" />
              </div>
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Total value</p>
              <p class="mt-1 text-xl font-bold tabular-nums text-linear-text">{{ dayAmount || '—' }}</p>
            </div>
            <div class="rounded-xl border border-linear-border bg-linear-field px-4 py-4">
              <div class="mb-3 flex h-9 w-9 items-center justify-center rounded-lg bg-linear-green/10 text-linear-green">
                <FontAwesomeIcon :icon="['fas', 'list']" />
              </div>
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Active tasks</p>
              <p class="mt-1 text-xl font-bold tabular-nums text-linear-text">{{ activeCount }}</p>
            </div>
            <div class="rounded-xl border border-linear-border bg-linear-field px-4 py-4">
              <div class="mb-3 flex h-9 w-9 items-center justify-center rounded-lg bg-linear-green/10 text-linear-green">
                <FontAwesomeIcon :icon="['fas', 'circle-check']" />
              </div>
              <p class="text-[10px] font-bold uppercase tracking-widest text-linear-secondary">Completed</p>
              <p class="mt-1 text-xl font-bold tabular-nums text-linear-text">{{ completedCount }}</p>
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-4 text-xs font-bold uppercase tracking-widest">
              <button
                  type="button"
                  class="cursor-pointer border-b-2 pb-2 transition-colors"
                  :class="filter === 'all' ? 'border-linear-green text-linear-green' : 'border-transparent text-linear-secondary hover:text-linear-text'"
                  @click="filter = 'all'"
              >
                All tasks ({{ selectedTasks.length }})
              </button>
              <button
                  type="button"
                  class="cursor-pointer border-b-2 pb-2 transition-colors"
                  :class="filter === 'active' ? 'border-linear-green text-linear-green' : 'border-transparent text-linear-secondary hover:text-linear-text'"
                  @click="filter = 'active'"
              >
                Active ({{ activeCount }})
              </button>
              <button
                  type="button"
                  class="cursor-pointer border-b-2 pb-2 transition-colors"
                  :class="filter === 'completed' ? 'border-linear-green text-linear-green' : 'border-transparent text-linear-secondary hover:text-linear-text'"
                  @click="filter = 'completed'"
              >
                Completed ({{ completedCount }})
              </button>
            </div>

            <label class="relative block w-full max-w-xs">
              <span class="sr-only">Search tasks</span>
              <FontAwesomeIcon
                  :icon="['fas', 'search']"
                  class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-xs text-linear-muted"
              />
              <input
                  v-model="search"
                  type="search"
                  placeholder="Search tasks..."
                  class="w-full rounded-md border border-linear-border bg-linear-field py-2 pr-3 pl-9 text-xs font-cyber-display normal-case text-linear-text outline-none focus:border-linear-border-hover"
              >
            </label>
          </div>

          <div class="overflow-hidden rounded-xl border border-linear-border">
            <div class="overflow-x-auto">
              <table class="min-w-full border-collapse text-left">
                <thead class="bg-linear-field text-[10px] font-bold uppercase tracking-widest text-linear-secondary">
                  <tr>
                    <th class="px-4 py-3 font-bold">Title</th>
                    <th class="px-4 py-3 font-bold">Length</th>
                    <th class="px-4 py-3 font-bold">Rate / hour</th>
                    <th class="px-4 py-3 font-bold">Total value</th>
                    <th class="px-4 py-3 font-bold">Status</th>
                    <th v-if="editable" class="px-4 py-3 font-bold">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="pagedTasks.length === 0">
                    <td :colspan="columnCount" class="px-4 py-10 text-center">
                      <div class="space-y-4">
                        <p class="text-xs uppercase tracking-wide text-linear-secondary">No tasks on this day.</p>
                        <button
                            v-if="editable && filter !== 'completed'"
                            type="button"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-dashed border-linear-green px-4 py-3 text-[11px] font-bold uppercase tracking-widest text-linear-green hover:bg-linear-field"
                            @click="openCreate"
                        >
                          <FontAwesomeIcon :icon="['fas', 'plus']" />
                          Create new task
                        </button>
                      </div>
                    </td>
                  </tr>
                  <tr
                      v-for="task in pagedTasks"
                      :key="task.key"
                      class="cursor-pointer border-t border-linear-border transition-colors hover:bg-linear-field/80"
                      @click="openView(task)"
                  >
                    <td class="px-4 py-4">
                      <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-linear-green/10 text-sm text-linear-green">
                          <FontAwesomeIcon :icon="['fas', taskIcon(task)]" />
                        </div>
                        <p class="min-w-0 truncate text-sm font-bold text-linear-text">{{ task.title }}</p>
                      </div>
                    </td>
                    <td class="px-4 py-4">
                      <span class="inline-flex items-center gap-2 text-xs tabular-nums text-linear-text">
                        <FontAwesomeIcon :icon="['fas', 'clock']" class="text-linear-muted" />
                        {{ task.minutes ? formatMinutes(task.minutes) : '—' }}
                      </span>
                    </td>
                    <td class="px-4 py-4">
                      <span class="inline-flex items-center gap-2 text-xs tabular-nums text-linear-text">
                        <FontAwesomeIcon :icon="['fas', 'bolt']" class="text-linear-muted" />
                        {{ taskRate(task) }}
                      </span>
                    </td>
                    <td class="px-4 py-4">
                      <span class="inline-flex items-center gap-2 text-xs font-bold tabular-nums text-linear-text">
                        <FontAwesomeIcon :icon="['fas', 'coins']" class="text-linear-muted" />
                        {{ taskValue(task) }}
                      </span>
                    </td>
                    <td class="px-4 py-4" @click.stop>
                      <div class="flex items-center gap-3">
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
                              @change="toggleComplete(task)"
                          >
                          <span class="h-5 w-9 rounded-full border border-linear-border bg-linear-field transition-colors peer-checked:border-linear-green peer-checked:bg-linear-green/30 peer-focus-visible:outline peer-focus-visible:outline-1 peer-focus-visible:outline-linear-green peer-disabled:opacity-50 after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-linear-secondary after:transition-transform peer-checked:after:translate-x-4 peer-checked:after:bg-linear-green" />
                        </label>
                        <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wide" :class="statusTextClass(task)">
                          <span class="h-2 w-2 rounded-full" :class="statusDotClass(task)" />
                          {{ workLabel(task) }}
                        </span>
                      </div>
                    </td>
                    <td v-if="editable" class="px-4 py-4" @click.stop>
                      <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-md border border-linear-border text-linear-secondary transition-colors hover:border-linear-green hover:text-linear-green"
                            aria-label="Edit task"
                            @click="openEdit(task)"
                        >
                          <FontAwesomeIcon :icon="['fas', 'pen']" />
                        </button>
                        <button
                            type="button"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-md border border-linear-red/50 bg-linear-red/10 text-linear-red transition-colors hover:border-linear-red"
                            aria-label="Delete task"
                            @click="onRemove(task)"
                        >
                          <FontAwesomeIcon :icon="['fas', 'trash-can']" />
                        </button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div
                v-if="filteredTasks.length > pageSize"
                class="flex items-center justify-center gap-2 border-t border-linear-border px-4 py-3"
            >
              <button
                  type="button"
                  class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-md border border-linear-border text-linear-secondary transition-colors hover:border-linear-border-hover hover:text-linear-text disabled:pointer-events-none disabled:opacity-40"
                  aria-label="Previous page"
                  :disabled="page <= 1"
                  @click="page = Math.max(1, page - 1)"
              >
                <FontAwesomeIcon :icon="['fas', 'chevron-left']" />
              </button>
              <button
                  v-for="pageNumber in pageCount"
                  :key="pageNumber"
                  type="button"
                  class="flex h-8 min-w-8 cursor-pointer items-center justify-center rounded-md px-2 text-xs font-bold"
                  :class="page === pageNumber ? 'bg-linear-green text-linear-base' : 'border border-linear-border text-linear-secondary hover:border-linear-border-hover'"
                  @click="page = pageNumber"
              >
                {{ pageNumber }}
              </button>
              <button
                  type="button"
                  class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-md border border-linear-border text-linear-secondary transition-colors hover:border-linear-border-hover hover:text-linear-text disabled:pointer-events-none disabled:opacity-40"
                  aria-label="Next page"
                  :disabled="page >= pageCount"
                  @click="page = Math.min(pageCount, page + 1)"
              >
                <FontAwesomeIcon :icon="['fas', 'chevron-right']" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Teleport>

  <ViewTaskModal
      :open="viewOpen"
      :task="viewingTask"
      :editable="editable"
      :pending="pending"
      :client-name="clientName"
      :date-label="selectedLabel"
      @close="closeView"
      @edit="openEdit"
      @toggle-complete="onViewToggleComplete"
  />

  <CreateTaskModal
      v-if="editable"
      :open="editorOpen"
      :task="editingTask"
      :pending="pending"
      :error="error"
      :default-rate="defaultRate"
      :default-currency="defaultCurrency"
      :client-name="clientName"
      :client-email="clientEmail"
      :date-label="selectedLabel"
      :day-minutes="dayMinutes"
      :day-amount="dayAmount"
      :day-task-count="selectedTasks.length"
      @close="closeEditor"
      @save="onSave"
  />
</template>
