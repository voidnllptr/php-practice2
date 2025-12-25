import { defineStore } from 'pinia'
import axios from 'axios'

const API_URL = 'http://localhost:8000/api'

axios.interceptors.request.use(config => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('token') || null
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    isAdmin: (state) => state.user?.role === 'admin'
  },

  actions: {
    async login(email, password) {
      try {
        const response = await axios.post(`${API_URL}/login`, {
          email,
          password
        })
        
        this.token = response.data.token
        this.user = response.data.user
        localStorage.setItem('token', this.token)
        
        return response.data
      } catch (error) {
        throw error.response?.data?.message || 'Ошибка входа'
      }
    },

    async register(userData) {
      try {
        const response = await axios.post(`${API_URL}/register`, userData)
        
        this.token = response.data.token
        this.user = response.data.user
        localStorage.setItem('token', this.token)
        
        return response.data
      } catch (error) {
        throw error.response?.data?.message || 'Ошибка регистрации'
      }
    },

    async logout() {
      try {
        await axios.post(`${API_URL}/logout`, {}, {
          headers: {
            Authorization: `Bearer ${this.token}`
          }
        })
      } catch (error) {
        console.error('Ошибка выхода:', error)
      } finally {
        this.token = null
        this.user = null
        localStorage.removeItem('token')
      }
    },

    async fetchUser() {
      try {
        const response = await axios.get(`${API_URL}/me`)
        
        this.user = response.data
        return response.data
      } catch (error) {
        this.logout()
        throw error
      }
    }
  }
})
