<template>
  <div class="video-detail">
    <div v-if="loading" class="loading">Загрузка...</div>
    <div v-else-if="error" class="error">{{ error }}</div>
    <div v-else-if="video" class="video-container">
      <div class="video-player-section">
        <video v-if="video.ssylka" :src="`http://localhost:8000/storage/${video.ssylka}`" controls class="video-player">Ваш браузер не поддерживает видео.</video>
        <div class="video-info-section">
          <h1 class="video-title">{{ video.nazvanie }}</h1>
          <div class="video-meta">
            <span class="video-author">Автор: {{ video.user?.name }}</span>
            <span class="video-views">{{ video.kolichestvo_prosmotrov }} просмотров</span>
            <span class="video-date">{{ formatDate(video.created_at) }}</span>
          </div>
          <div v-if="video.opisanie" class="video-description">
            <h3>Описание</h3>
            <p>{{ video.opisanie }}</p>
          </div>
          <div class="video-actions">
            <button @click="handleLike('like')" :class="['action-btn', 'like-btn', { active: userLike === 'like' }]" :disabled="!isAuthenticated">👍 {{ likeCount }}</button>
            <button @click="handleLike('dislike')" :class="['action-btn', 'dislike-btn', { active: userLike === 'dislike' }]" :disabled="!isAuthenticated">👎 {{ dislikeCount }}</button>
          </div>
        </div>
      </div>
      <div class="comments-section">
        <h2>Комментарии ({{ comments.length }})</h2>
        <div v-if="isAuthenticated" class="comment-form">
          <textarea v-model="newComment" placeholder="Написать комментарий..." rows="3" class="comment-input"></textarea>
          <button @click="addComment" :disabled="!newComment.trim()" class="comment-submit-btn">Отправить</button>
        </div>
        <div v-else class="login-prompt">
          <p>Войдите, чтобы оставить комментарий</p>
          <router-link to="/login" class="login-link">Войти</router-link>
        </div>
        <div v-if="commentsLoading" class="loading">Загрузка комментариев...</div>
        <div v-else-if="comments.length === 0" class="no-comments">Комментариев пока нет</div>
        <div v-else class="comments-list">
          <div v-for="comment in comments" :key="comment.id" class="comment-item">
            <div class="comment-header">
              <span class="comment-author">{{ comment.user?.name }}</span>
              <span class="comment-date">{{ formatDate(comment.created_at) }}</span>
            </div>
            <div class="comment-content">{{ comment.soderzhimoe }}</div>
            <div v-if="isAuthenticated" class="comment-actions">
              <button @click="replyToComment(comment.id)" class="reply-btn">Ответить</button>
              <button v-if="comment.user_id === currentUserId || isAdmin" @click="deleteComment(comment.id)" class="delete-btn">Удалить</button>
            </div>
            <div v-if="replyingTo === comment.id" class="reply-form">
              <textarea v-model="replyText" placeholder="Написать ответ..." rows="2" class="comment-input"></textarea>
              <div class="reply-actions">
                <button @click="submitReply(comment.id)" :disabled="!replyText.trim()" class="comment-submit-btn">Отправить</button>
                <button @click="cancelReply" class="cancel-btn">Отмена</button>
              </div>
            </div>
            <div v-if="comment.replies && comment.replies.length > 0" class="replies">
              <div v-for="reply in comment.replies" :key="reply.id" class="reply-item">
                <div class="comment-header">
                  <span class="comment-author">{{ reply.user?.name }}</span>
                  <span class="comment-date">{{ formatDate(reply.created_at) }}</span>
                </div>
                <div class="comment-content">{{ reply.soderzhimoe }}</div>
                <button v-if="reply.user_id === currentUserId || isAdmin" @click="deleteComment(reply.id)" class="delete-btn">Удалить</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useVideoStore } from '../stores/video'
import { useAuthStore } from '../stores/auth'
import axios from 'axios'

const API_URL = 'http://localhost:8000/api'

export default {
  name: 'VideoDetail',
  setup() {
    const route = useRoute()
    const router = useRouter()
    const videoStore = useVideoStore()
    const authStore = useAuthStore()
    
    const video = ref(null)
    const comments = ref([])
    const loading = ref(true)
    const commentsLoading = ref(false)
    const error = ref('')
    const newComment = ref('')
    const replyText = ref('')
    const replyingTo = ref(null)
    const userLike = ref(null)
    
    const isAuthenticated = computed(() => authStore.isAuthenticated)
    const isAdmin = computed(() => authStore.isAdmin)
    const currentUserId = computed(() => authStore.user?.id)
    
    const likeCount = computed(() => {
      if (!video.value) return 0
      return video.value.likes?.filter(l => l.tip === 'like').length || 0
    })
    
    const dislikeCount = computed(() => {
      if (!video.value) return 0
      return video.value.likes?.filter(l => l.tip === 'dislike').length || 0
    })
    
    const loadVideo = async () => {
      loading.value = true
      error.value = ''
      try {
        const token = localStorage.getItem('token')
        const headers = token ? { Authorization: `Bearer ${token}` } : {}
        const response = await axios.get(`${API_URL}/videos/${route.params.id}`, { headers })
        video.value = response.data
        if (video.value.likes && authStore.user) {
          const userLikeObj = video.value.likes.find(l => l.user_id === authStore.user.id)
          userLike.value = userLikeObj ? userLikeObj.tip : null
        }
        await loadComments()
      } catch (err) {
        error.value = err.response?.data?.message || 'Ошибка загрузки видео'
      } finally {
        loading.value = false
      }
    }
    
    const loadComments = async () => {
      commentsLoading.value = true
      try {
        const response = await axios.get(`${API_URL}/videos/${route.params.id}/comments`)
        comments.value = response.data
      } catch (err) {
        console.error('Ошибка загрузки комментариев:', err)
      } finally {
        commentsLoading.value = false
      }
    }
    
    const handleLike = async (type) => {
      if (!isAuthenticated.value) {
        router.push('/login')
        return
      }
      try {
        const token = localStorage.getItem('token')
        await axios.post(`${API_URL}/likes`, {
          video_id: parseInt(route.params.id),
          tip: type
        }, {
          headers: { Authorization: `Bearer ${token}` }
        })
        await loadVideo()
      } catch (err) {
        console.error('Ошибка оценки:', err)
      }
    }
    
    const addComment = async () => {
      if (!newComment.value.trim()) return
      try {
        const token = localStorage.getItem('token')
        await axios.post(`${API_URL}/comments`, {
          video_id: parseInt(route.params.id),
          soderzhimoe: newComment.value
        }, {
          headers: { Authorization: `Bearer ${token}` }
        })
        newComment.value = ''
        await loadComments()
      } catch (err) {
        console.error('Ошибка добавления комментария:', err)
      }
    }
    
    const replyToComment = (commentId) => {
      replyingTo.value = commentId
      replyText.value = ''
    }
    
    const cancelReply = () => {
      replyingTo.value = null
      replyText.value = ''
    }
    
    const submitReply = async (parentId) => {
      if (!replyText.value.trim()) return
      try {
        const token = localStorage.getItem('token')
        await axios.post(`${API_URL}/comments`, {
          video_id: parseInt(route.params.id),
          soderzhimoe: replyText.value,
          roditel_id: parentId
        }, {
          headers: { Authorization: `Bearer ${token}` }
        })
        cancelReply()
        await loadComments()
      } catch (err) {
        console.error('Ошибка добавления ответа:', err)
      }
    }
    
    const deleteComment = async (commentId) => {
      if (!confirm('Удалить комментарий?')) return
      try {
        const token = localStorage.getItem('token')
        await axios.delete(`${API_URL}/comments/${commentId}`, {
          headers: { Authorization: `Bearer ${token}` }
        })
        await loadComments()
      } catch (err) {
        console.error('Ошибка удаления комментария:', err)
      }
    }
    
    const formatDate = (dateString) => {
      const date = new Date(dateString)
      return date.toLocaleDateString('ru-RU', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      })
    }
    
    onMounted(() => {
      loadVideo()
    })
    
    return {
      video,
      comments,
      loading,
      commentsLoading,
      error,
      newComment,
      replyText,
      replyingTo,
      userLike,
      isAuthenticated,
      isAdmin,
      currentUserId,
      likeCount,
      dislikeCount,
      handleLike,
      addComment,
      replyToComment,
      cancelReply,
      submitReply,
      deleteComment,
      formatDate
    }
  }
}
</script>

<style scoped>
.video-detail { max-width: 1200px; margin: 0 auto; padding: 20px; }
.loading, .error { text-align: center; padding: 40px; font-size: 18px; }
.error { color: #dc3545; }
.video-container { background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.video-player-section { margin-bottom: 30px; }
.video-player { width: 100%; max-height: 600px; border-radius: 8px; background: #000; }
.video-info-section { margin-top: 20px; }
.video-title { font-size: 24px; font-weight: 600; margin-bottom: 15px; color: #333; }
.video-meta { display: flex; gap: 20px; margin-bottom: 20px; color: #666; font-size: 14px; }
.video-description { margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 4px; }
.video-description h3 { margin-bottom: 10px; font-size: 18px; }
.video-actions { display: flex; gap: 15px; margin-top: 20px; }
.action-btn { padding: 10px 20px; border: 2px solid #ddd; border-radius: 4px; background: white; cursor: pointer; font-size: 16px; transition: all 0.3s; }
.action-btn:hover:not(:disabled) { background: #f8f9fa; }
.action-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.action-btn.active { border-color: #007bff; background: #e7f3ff; }
.like-btn.active { border-color: #28a745; background: #d4edda; }
.dislike-btn.active { border-color: #dc3545; background: #f8d7da; }
.comments-section { margin-top: 40px; background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.comments-section h2 { margin-bottom: 20px; font-size: 20px; }
.comment-form { margin-bottom: 30px; }
.comment-input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; font-family: inherit; resize: vertical; margin-bottom: 10px; }
.comment-submit-btn { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; transition: background-color 0.3s; }
.comment-submit-btn:hover:not(:disabled) { background: #0056b3; }
.comment-submit-btn:disabled { opacity: 0.6; cursor: not-allowed; }
.login-prompt { text-align: center; padding: 20px; background: #f8f9fa; border-radius: 4px; margin-bottom: 30px; }
.login-link { color: #007bff; text-decoration: none; font-weight: 600; }
.login-link:hover { text-decoration: underline; }
.no-comments { text-align: center; padding: 40px; color: #666; }
.comments-list { display: flex; flex-direction: column; gap: 20px; }
.comment-item { padding: 15px; background: #f8f9fa; border-radius: 4px; }
.comment-header { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
.comment-author { font-weight: 600; color: #333; }
.comment-date { color: #666; }
.comment-content { margin-bottom: 10px; line-height: 1.6; color: #333; }
.comment-actions { display: flex; gap: 10px; }
.reply-btn, .delete-btn { padding: 5px 10px; border: none; background: transparent; color: #007bff; cursor: pointer; font-size: 12px; text-decoration: underline; }
.delete-btn { color: #dc3545; }
.reply-btn:hover, .delete-btn:hover { opacity: 0.8; }
.reply-form { margin-top: 15px; padding: 15px; background: white; border-radius: 4px; }
.reply-actions { display: flex; gap: 10px; }
.cancel-btn { padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
.cancel-btn:hover { background: #5a6268; }
.replies { margin-top: 15px; margin-left: 30px; padding-left: 15px; border-left: 2px solid #ddd; }
.reply-item { margin-bottom: 10px; padding: 10px; background: white; border-radius: 4px; }
</style>

