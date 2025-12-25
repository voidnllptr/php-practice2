<template>
  <div class="home">
    <h1>Популярные видео</h1>
    
    <div v-if="loading" class="loading">
      Загрузка...
    </div>
    
    <div v-else-if="videos.length === 0" class="no-videos">
      Видео не найдены
    </div>
    
    <div v-else class="video-grid">
      <div v-for="video in videos" :key="video.id" class="video-card" @click="goToVideo(video.id)">
        <div class="video-thumbnail">
          <img 
            v-if="video.oblozhka" 
            :src="`/storage/${video.oblozhka}`" 
            :alt="video.nazvanie"
          />
          <div v-else class="no-thumbnail">
            Нет обложки
          </div>
        </div>
        
        <div class="video-info">
          <h3 class="video-title">{{ video.nazvanie }}</h3>
          <p class="video-author">{{ video.user.name }}</p>
          <div class="video-stats">
            <span>{{ video.kolichestvo_prosmotrov }} просмотров</span>
            <span>{{ formatDate(video.created_at) }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useVideoStore } from '../stores/video'

export default {
  name: 'Home',
  setup() {
    const router = useRouter()
    const videoStore = useVideoStore()
    
    const videos = ref([])
    const loading = ref(true)
    
    const loadVideos = async () => {
      try {
        videos.value = await videoStore.fetchVideos()
      } catch (error) {
        console.error('Ошибка загрузки видео:', error)
      } finally {
        loading.value = false
      }
    }
    
    const goToVideo = (id) => {
      router.push(`/video/${id}`)
    }
    
    const formatDate = (dateString) => {
      const date = new Date(dateString)
      return date.toLocaleDateString('ru-RU')
    }
    
    onMounted(() => {
      loadVideos()
    })
    
    return {
      videos,
      loading,
      goToVideo,
      formatDate
    }
  }
}
</script>

<style scoped>
.home {
  padding: 20px;
}

.loading, .no-videos {
  text-align: center;
  padding: 40px;
  font-size: 18px;
  color: #666;
}

.video-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 20px;
  margin-top: 20px;
}

.video-card {
  background: white;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
}

.video-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.video-thumbnail {
  position: relative;
  padding-bottom: 56.25%;
  background: #f0f0f0;
}

.video-thumbnail img {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.no-thumbnail {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  color: #666;
  font-size: 14px;
}

.video-info {
  padding: 15px;
}

.video-title {
  font-size: 16px;
  font-weight: 600;
  margin-bottom: 8px;
  line-height: 1.4;
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.video-author {
  color: #666;
  font-size: 14px;
  margin-bottom: 8px;
}

.video-stats {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  color: #888;
}
</style>
