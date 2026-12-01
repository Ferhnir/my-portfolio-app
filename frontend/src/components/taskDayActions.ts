import type { InjectionKey, Ref } from 'vue'

export interface TaskDraft {
    title: string
    minutes: string
}

export interface TaskDayActions {
    label: string
    canSave: boolean
    pending: boolean
    submit: () => void
    remove: () => void
    draft: TaskDraft | null
    rateOpen: boolean
    rateDraft: string
    rateError: string
    setRateDraft: (value: string) => void
    closeRate: () => void
    applyRate: () => void
}

export const taskDayActionsKey: InjectionKey<Ref<TaskDayActions | null>> = Symbol('taskDayActions')
