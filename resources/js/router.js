import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from './stores/auth'

import Menu from './pages/Menu.vue'
import Cart from './pages/Cart.vue'
import OrderConfirmation from './pages/OrderConfirmation.vue'
import Login from './pages/Login.vue'
import Register from './pages/Register.vue'
import Account from './pages/Account.vue'
import Employee from './pages/Employee.vue'
import Kitchen from './pages/Kitchen.vue'
import QRCodes from './pages/QRCodes.vue'
import Admin from './pages/Admin.vue'
import Stats from './pages/Stats.vue'
import Employees from './pages/Employees.vue'
import ForgotPassword from './pages/ForgotPassword.vue'
import ResetPassword from './pages/ResetPassword.vue'
import Payment from './pages/Payment.vue'

const routes = [
    // Public
    { path: '/table/:tableId', component: Menu },
    { path: '/table/:tableId/cart', component: Cart },
    { path: '/order/:orderId/confirmation', component: OrderConfirmation },
    { path: '/login', component: Login },
    { path: '/register', component: Register },
    { path: '/order/:orderId/payment', component: Payment },

    // Customer
    { path: '/account', component: Account, meta: { requiresAuth: true, role: 'customer' } },

    // Employee + Admin
    { path: '/employee', component: Employee, meta: { requiresAuth: true, role: 'employee' } },
    { path: '/kitchen', component: Kitchen, meta: { requiresAuth: true, role: 'employee' } },

    // Admin only
    { path: '/qrcodes', component: QRCodes, meta: { requiresAuth: true, role: 'admin' } },
    { path: '/admin', component: Admin, meta: { requiresAuth: true, role: 'admin' } },
    { path: '/admin/stats', component: Stats, meta: { requiresAuth: true, role: 'admin' } },

    { path: '/admin/employees', component: Employees, meta: { requiresAuth: true, role: 'admin' } },

    { path: '/', redirect: '/table/1' },

    { path: '/forgot-password', component: ForgotPassword },
    { path: '/reset-password', component: ResetPassword },
]

const router = createRouter({
    history: createWebHistory(),
    routes,
})

router.beforeEach((to, from, next) => {
    const auth = useAuthStore()

    if (to.meta.requiresAuth && !auth.isLoggedIn) {
        next('/login')
        return
    }

    if (to.meta.role === 'admin' && !auth.isAdmin) {
        next('/login')
        return
    }

    if (to.meta.role === 'employee' && !auth.isEmployee) {
        next('/login')
        return
    }

    if (to.meta.role === 'customer' && !auth.isLoggedIn) {
        next('/login')
        return
    }

    next()
})

export default router