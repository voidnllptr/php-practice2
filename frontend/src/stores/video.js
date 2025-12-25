import { defineStore } from 'pinia'
import axios from 'axios'

const API_URL = 'http://localhost:8000/api'

const getAuthHeaders = () => {
  const token = localStorage.getItem('token')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

export const useVideoStore = defineStore('video', {
  state: () => ({
    videos: [],
    currentVideo: null,
    loading: false
  }),

  actions: {
    async fetchVideos() {
      this.loading = true
      try {
        const response = await axios.get(`${API_URL}/videos`, {
          headers: getAuthHeaders()
        })
        this.videos = response.data
        return response.data
      } catch (error) {
        throw error.response?.data?.message || 'Ошибка загрузки видео'
      } finally {
        this.loading = false
      }
    },

    async fetchVideo(id) {
      this.loading = true
      try {
        const response = await axios.get(`${API_URL}/videos/${id}`, {
          headers: getAuthHeaders()
        })
        this.currentVideo = response.data
        return response.data
      } catch (error) {
        throw error.response?.data?.message || 'Ошибка загрузки видео'
      } finally {
        this.loading = false
      }
    },

    async uploadVideo(formData) {
      try {
        const token = localStorage.getItem('token')
        const response = await axios.post(`${API_URL}/videos`, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
            Authorization: `Bearer ${token}`
          }
        })
        
        return response.data
      } catch (error) {
        throw error.response?.data?.message || 'Ошибка загрузки видео'
      }
    },

    async likeVideo(videoId, type) {
      try {
        const token = localStorage.getItem('token')
        const response = await axios.post(`${API_URL}/likes`, {
          video_id: videoId,
          tip: type
        }, {
          headers: {
            Authorization: `Bearer ${token}`
          }
        })
        
        return response.data
      } catch (error) {
        throw error.response?.data?.message || 'Ошибка оценки видео'
      }
    },

    async addComment(videoId, content, parentId = null) {
      try {
        const token = localStorage.getItem('token')
        const response = await axios.post(`${API_URL}/comments`, {
          video_id: videoId,
          soderzhimoe: content,
          roditel_id: parentId
        }, {
          headers: {
            Authorization: `Bearer ${token}`
          }
        })
        
        return response.data
      } catch (error) {
        throw error.response?.data?.message || 'Ошибка добавления комментария'
      }
    }
  }
})
