import { createRouter, createWebHistory } from 'vue-router'
import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
    {
        path: '/login',
        name: 'login',
        component: () => import('@/pages/Login.vue')
    },
    {
        path: '/forgot-password',
        name: 'forgot-password',
        component: () => import('@/pages/ForgotPassword.vue')
    },
    {
        path: '/',
        name: 'cases',
        component: () => import('@/pages/Cases.vue')
    },
    {
        path: '/cases/:id',
        name: 'case-study',
        component: () => import('@/pages/CaseStudy.vue')
    },
    {
        path: '/tech-stack',
        name: 'tech-stack',
        component: () => import('@/pages/TechStack.vue')
    },
    {
        path: '/employment',
        name: 'employment',
        component: () => import('@/pages/Employment.vue')
    },
    {
        path: '/education',
        name: 'education',
        component: () => import('@/pages/Education.vue')
    },
    {
        path: '/api-docs',
        name: 'api-docs',
        component: () => import('@/pages/Placeholder.vue')
    },
    {
        path: '/contact',
        name: 'contact',
        component: () => import('@/pages/Contact.vue')
    },
    {
        path: '/completed-tasks',
        name: 'completed-tasks',
        component: () => import('@/pages/CompletedTasks.vue')
    },
    {
        path: '/completed-tasks/portal',
        name: 'customer-portal',
        component: () => import('@/pages/CustomerTasks.vue')
    },
    {
        path: '/completed-tasks/access/:uuid/:token',
        name: 'customer-access-redeem',
        component: () => import('@/pages/CustomerAccessRedeem.vue')
    },
    {
        path: '/completed-tasks/:token',
        name: 'customer-tasks',
        component: () => import('@/pages/CustomerTasks.vue')
    },
    {
        path: '/job-applications',
        name: 'job-applications',
        component: () => import('@/pages/Placeholder.vue')
    }
]

const router = createRouter({
    history: createWebHistory(),
    routes
})

export default router // 💡 Make sure this is an export default statement
