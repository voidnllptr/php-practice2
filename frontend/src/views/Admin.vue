<template>
  <div class="admin">
    <h1>Панель администратора</h1>
    <div class="admin-tabs">
      <button @click="activeTab = 'dashboard'" :class="['tab-btn', { active: activeTab === 'dashboard' }]">Статистика</button>
      <button @click="activeTab = 'videos'" :class="['tab-btn', { active: activeTab === 'videos' }]">Видео</button>
      <button @click="activeTab = 'users'" :class="['tab-btn', { active: activeTab === 'users' }]">Пользователи</button>
    </div>
    <div v-if="loading" class="loading">Загрузка...</div>
    <div v-else class="admin-content">
      <div v-if="activeTab === 'dashboard'" class="dashboard">
        <div class="stats-grid">
          <div class="stat-card">
            <h3>Всего пользователей</h3>
            <p class="stat-value">{{ stats.users_count || 0 }}</p>
          </div>
          <div class="stat-card">
            <h3>Всего видео</h3>
            <p class="stat-value">{{ stats.videos_count || 0 }}</p>
          </div>
          <div class="stat-card">
            <h3>Заблокированных видео</h3>
            <p class="stat-value">{{ stats.blocked_videos_count || 0 }}</p>
          </div>
          <div class="stat-card">
            <h3>Всего просмотров</h3>
            <p class="stat-value">{{ stats.total_views || 0 }}</p>
          </div>
        </div>
      </div>
      <div v-if="activeTab === 'videos'" class="videos-admin">
        <div class="table-container">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Автор</th>
                <th>Просмотры</th>
                <th>Статус</th>
                <th>Действия</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="video in videos" :key="video.id">
                <td>{{ video.id }}</td>
                <td class="video-title-cell"><router-link :to="`/video/${video.id}`">{{ video.nazvanie }}</router-link></td>
                <td>{{ video.user?.name }}</td>
                <td>{{ video.kolichestvo_prosmotrov }}</td>
                <td><span :class="['status-badge', video.zablokirovano ? 'blocked' : 'active']">{{ video.zablokirovano ? 'Заблокировано' : 'Активно' }}</span></td>
                <td>
                  <div class="action-buttons">
                    <button v-if="!video.zablokirovano" @click="blockVideo(video.id)" class="btn-block">Заблокировать</button>
                    <button v-else @click="unblockVideo(video.id)" class="btn-unblock">Разблокировать</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-if="blockingVideo" class="block-modal">
          <div class="modal-content">
            <h3>Заблокировать видео</h3>
            <textarea v-model="blockReason" placeholder="Причина блокировки..." rows="4" class="block-reason-input"></textarea>
            <div class="modal-actions">
              <button @click="confirmBlock" class="btn-confirm">Подтвердить</button>
              <button @click="cancelBlock" class="btn-cancel">Отмена</button>
            </div>
          </div>
        </div>
      </div>
      <div v-if="activeTab === 'users'" class="users-admin">
        <div class="table-container">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Имя</th>
                <th>Email</th>
                <th>Роль</th>
                <th>Статус</th>
                <th>Видео</th>
                <th>Действия</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in users" :key="user.id">
                <td>{{ user.id }}</td>
                <td>{{ user.name }}</td>
                <td>{{ user.email }}</td>
                <td>
                  <select v-model="user.role" @change="updateUserRole(user.id, user.role)" class="role-select">
                    <option value="user">Пользователь</option>
                    <option value="admin">Администратор</option>
                  </select>
                </td>
                <td><span :class="['status-badge', user.blocked ? 'blocked' : 'active']">{{ user.blocked ? 'Заблокирован' : 'Активен' }}</span></td>
                <td>{{ user.videos_count || 0 }}</td>
                <td>
                  <div class="action-buttons">
                    <button v-if="!user.blocked" @click="blockUser(user.id)" class="btn-block">Заблокировать</button>
                    <button v-else @click="unblockUser(user.id)" class="btn-unblock">Разблокировать</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, watch } from 'vue'
import axios from 'axios'

const API_URL = 'http://localhost:8000/api'

export default {
  name: 'Admin',
  setup() {
    const activeTab = ref('dashboard')
    const loading = ref(false)
    const stats = ref({})
    const videos = ref([])
    const users = ref([])
    const blockingVideo = ref(null)
    const blockReason = ref('')
    
    const loadDashboard = async () => {
      loading.value = true
      try {
        const token = localStorage.getItem('token')
        const response = await axios.get(`${API_URL}/admin/dashboard`, {
          headers: { Authorization: `Bearer ${token}` }
        })
        stats.value = response.data
      } catch (error) {
        console.error('Ошибка загрузки статистики:', error)
      } finally {
        loading.value = false
      }
    }
    
    const loadVideos = async () => {
      loading.value = true
      try {
        const token = localStorage.getItem('token')
        const response = await axios.get(`${API_URL}/admin/videos`, {
          headers: { Authorization: `Bearer ${token}` }
        })
        videos.value = response.data
      } catch (error) {
        console.error('Ошибка загрузки видео:', error)
      } finally {
        loading.value = false
      }
    }
    
    const loadUsers = async () => {
      loading.value = true
      try {
        const token = localStorage.getItem('token')
        const response = await axios.get(`${API_URL}/admin/users`, {
          headers: { Authorization: `Bearer ${token}` }
        })
        users.value = response.data
      } catch (error) {
        console.error('Ошибка загрузки пользователей:', error)
      } finally {
        loading.value = false
      }
    }
    
    const blockVideo = (videoId) => {
      blockingVideo.value = videoId
      blockReason.value = ''
    }
    
    const cancelBlock = () => {
      blockingVideo.value = null
      blockReason.value = ''
    }
    
    const confirmBlock = async () => {
      if (!blockReason.value.trim()) {
        alert('Укажите причину блокировки')
        return
      }
      try {
        const token = localStorage.getItem('token')
        await axios.post(`${API_URL}/videos/${blockingVideo.value}/block`, {
          prichina_blokirovki: blockReason.value
        }, {
          headers: { Authorization: `Bearer ${token}` }
        })
        cancelBlock()
        await loadVideos()
      } catch (error) {
        console.error('Ошибка блокировки видео:', error)
        alert('Ошибка блокировки видео')
      }
    }
    
    const unblockVideo = async (videoId) => {
      if (!confirm('Разблокировать видео?')) return
      try {
        const token = localStorage.getItem('token')
        await axios.post(`${API_URL}/videos/${videoId}/unblock`, {}, {
          headers: { Authorization: `Bearer ${token}` }
        })
        await loadVideos()
      } catch (error) {
        console.error('Ошибка разблокировки видео:', error)
        alert('Ошибка разблокировки видео')
      }
    }
    
    const updateUserRole = async (userId, role) => {
      try {
        const token = localStorage.getItem('token')
        await axios.put(`${API_URL}/admin/users/${userId}/role`, {
          role: role
        }, {
          headers: { Authorization: `Bearer ${token}` }
        })
      } catch (error) {
        console.error('Ошибка обновления роли:', error)
        alert('Ошибка обновления роли')
      }
    }
    
    const blockUser = async (userId) => {
      if (!confirm('Заблокировать пользователя?')) return
      try {
        const token = localStorage.getItem('token')
        await axios.post(`${API_URL}/admin/users/${userId}/block`, {}, {
          headers: { Authorization: `Bearer ${token}` }
        })
        await loadUsers()
      } catch (error) {
        console.error('Ошибка блокировки пользователя:', error)
        alert('Ошибка блокировки пользователя')
      }
    }
    
    const unblockUser = async (userId) => {
      if (!confirm('Разблокировать пользователя?')) return
      try {
        const token = localStorage.getItem('token')
        await axios.post(`${API_URL}/admin/users/${userId}/unblock`, {}, {
          headers: { Authorization: `Bearer ${token}` }
        })
        await loadUsers()
      } catch (error) {
        console.error('Ошибка разблокировки пользователя:', error)
        alert('Ошибка разблокировки пользователя')
      }
    }
    
    const watchActiveTab = () => {
      if (activeTab.value === 'dashboard') {
        loadDashboard()
      } else if (activeTab.value === 'videos') {
        loadVideos()
      } else if (activeTab.value === 'users') {
        loadUsers()
      }
    }
    
    onMounted(() => {
      watchActiveTab()
    })
    
    watch(activeTab, () => {
      watchActiveTab()
    })
    
    return {
      activeTab,
      loading,
      stats,
      videos,
      users,
      blockingVideo,
      blockReason,
      blockVideo,
      cancelBlock,
      confirmBlock,
      unblockVideo,
      updateUserRole,
      blockUser,
      unblockUser
    }
  }
}
</script>

<style scoped>
.admin { max-width: 1400px; margin: 0 auto; padding: 20px; }
.admin h1 { margin-bottom: 30px; color: #333; }
.admin-tabs { display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid #ddd; }
.tab-btn { padding: 12px 24px; border: none; background: transparent; cursor: pointer; font-size: 16px; color: #666; border-bottom: 3px solid transparent; transition: all 0.3s; }
.tab-btn:hover { color: #007bff; }
.tab-btn.active { color: #007bff; border-bottom-color: #007bff; font-weight: 600; }
.loading { text-align: center; padding: 40px; font-size: 18px; color: #666; }
.dashboard { background: white; border-radius: 8px; padding: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
.stat-card { background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center; }
.stat-card h3 { margin-bottom: 10px; color: #666; font-size: 14px; font-weight: 600; }
.stat-value { font-size: 36px; font-weight: 700; color: #007bff; }
.table-container { background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); overflow-x: auto; }
.admin-table { width: 100%; border-collapse: collapse; }
.admin-table th { background: #f8f9fa; padding: 12px; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #ddd; }
.admin-table td { padding: 12px; border-bottom: 1px solid #eee; }
.admin-table tr:hover { background: #f8f9fa; }
.video-title-cell a { color: #007bff; text-decoration: none; }
.video-title-cell a:hover { text-decoration: underline; }
.status-badge { padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; }
.status-badge.active { background: #d4edda; color: #155724; }
.status-badge.blocked { background: #f8d7da; color: #721c24; }
.action-buttons { display: flex; gap: 10px; }
.btn-block, .btn-unblock { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; transition: all 0.3s; }
.btn-block { background: #dc3545; color: white; }
.btn-block:hover { background: #c82333; }
.btn-unblock { background: #28a745; color: white; }
.btn-unblock:hover { background: #218838; }
.role-select { padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; cursor: pointer; }
.block-modal { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; justify-content: center; align-items: center; z-index: 1000; }
.modal-content { background: white; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%; }
.modal-content h3 { margin-bottom: 20px; color: #333; }
.block-reason-input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; font-family: inherit; resize: vertical; margin-bottom: 20px; }
.modal-actions { display: flex; gap: 10px; justify-content: flex-end; }
.btn-confirm { padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
.btn-confirm:hover { background: #c82333; }
.btn-cancel { padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
.btn-cancel:hover { background: #5a6268; }
</style>

