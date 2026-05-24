import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useAuthStore = defineStore('auth', () => {
    const token = ref(localStorage.getItem('auth_token') || null)
    const user = ref(JSON.parse(localStorage.getItem('auth_user') || 'null'))

    const isLoggedIn = computed(() => !!token.value)
    const isAdmin = computed(() => user.value?.role === 'admin')
    const isEmployee = computed(() => ['employee', 'admin'].includes(user.value?.role))
    const isCustomer = computed(() => user.value?.role === 'customer')

    async function login(email, password) {
        const response = await fetch('/api/auth/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        })
        const data = await response.json()
        if (!response.ok) throw new Error(data.message || 'Login failed')
        setAuth(data.token, data.user)
        return data.user
    }

    async function register(name, email, password) {
        const response = await fetch('/api/auth/register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, email, password })
        })
        const data = await response.json()
        if (!response.ok) throw new Error(data.message || 'Register failed')
        setAuth(data.token, data.user)
        return data.user
    }

    async function logout() {
        await fetch('/api/auth/logout', {
            method: 'POST',
            headers: authHeaders()
        })
        clearAuth()
    }

    function setAuth(t, u) {
        token.value = t
        user.value = u
        localStorage.setItem('auth_token', t)
        localStorage.setItem('auth_user', JSON.stringify(u))
    }

    function clearAuth() {
        token.value = null
        user.value = null
        localStorage.removeItem('auth_token')
        localStorage.removeItem('auth_user')
    }

    function authHeaders() {
        return {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token.value}`
        }
    }

    return { token, user, isLoggedIn, isAdmin, isEmployee, isCustomer, login, register, logout, authHeaders, clearAuth }
})