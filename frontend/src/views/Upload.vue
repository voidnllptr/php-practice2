<template>
  <div class="upload">
    <h2>Загрузить видео</h2>
    
    <div class="upload-form">
      <form @submit.prevent="handleUpload">
        <div class="form-group">
          <label for="nazvanie">Название видео</label>
          <input
            id="nazvanie"
            v-model="form.nazvanie"
            type="text"
            required
            placeholder="Введите название видео"
          />
        </div>
        
        <div class="form-group">
          <label for="opisanie">Описание</label>
          <textarea
            id="opisanie"
            v-model="form.opisanie"
            placeholder="Введите описание видео"
            rows="4"
          ></textarea>
        </div>
        
        <div class="form-group">
          <label for="video">Видео файл</label>
          <input
            id="video"
            ref="videoFile"
            type="file"
            required
            accept="video/*"
            @change="handleVideoChange"
          />
          <div v-if="videoFileName" class="file-info">
            Выбран файл: {{ videoFileName }}
          </div>
        </div>
        
        <div class="form-group">
          <label for="oblozhka">Обложка (необязательно)</label>
          <input
            id="oblozhka"
            ref="oblozhkaFile"
            type="file"
            accept="image/*"
            @change="handleOblozhkaChange"
          />
          <div v-if="oblozhkaFileName" class="file-info">
            Выбран файл: {{ oblozhkaFileName }}
          </div>
        </div>
        
        <div class="form-group">
          <label for="dostup">Доступ</label>
          <select id="dostup" v-model="form.dostup" required>
            <option value="publichnoe">Публичное</option>
            <option value="privatnoe">Приватное</option>
            <option value="po_ssylke">По ссылке</option>
          </select>
        </div>
        
        <div v-if="error" class="error">
          {{ error }}
        </div>
        
        <div v-if="success" class="success">
          {{ success }}
        </div>
        
        <button type="submit" :disabled="loading" class="submit-btn">
          {{ loading ? 'Загрузка...' : 'Загрузить видео' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useVideoStore } from '../stores/video'

export default {
  name: 'Upload',
  setup() {
    const router = useRouter()
    const videoStore = useVideoStore()
    
    const form = ref({
      nazvanie: '',
      opisanie: '',
      dostup: 'publichnoe'
    })
    
    const videoFile = ref(null)
    const oblozhkaFile = ref(null)
    const videoFileName = ref('')
    const oblozhkaFileName = ref('')
    
    const loading = ref(false)
    const error = ref('')
    const success = ref('')
    
    const handleVideoChange = (event) => {
      const file = event.target.files[0]
      if (file) {
        videoFileName.value = file.name
      }
    }
    
    const handleOblozhkaChange = (event) => {
      const file = event.target.files[0]
      if (file) {
        oblozhkaFileName.value = file.name
      }
    }
    
    const handleUpload = async () => {
      loading.value = true
      error.value = ''
      success.value = ''
      
      try {
        const formData = new FormData()
        formData.append('nazvanie', form.value.nazvanie)
        formData.append('opisanie', form.value.opisanie)
        formData.append('dostup', form.value.dostup)
        
        if (videoFile.value?.files[0]) {
          formData.append('video', videoFile.value.files[0])
        }
        
        if (oblozhkaFile.value?.files[0]) {
          formData.append('oblozhka', oblozhkaFile.value.files[0])
        }
        
        await videoStore.uploadVideo(formData)
        success.value = 'Видео успешно загружено!'
        
        setTimeout(() => {
          router.push('/')
        }, 2000)
        
      } catch (err) {
        error.value = err
      } finally {
        loading.value = false
      }
    }
    
    return {
      form,
      videoFile,
      oblozhkaFile,
      videoFileName,
      oblozhkaFileName,
      loading,
      error,
      success,
      handleVideoChange,
      handleOblozhkaChange,
      handleUpload
    }
  }
}
</script>

<style scoped>
.upload {
  max-width: 600px;
  margin: 0 auto;
  padding: 20px;
}

.upload-form {
  background: white;
  padding: 40px;
  border-radius: 8px;
  box-shadow: 0 4px 16px rgba(0,0,0,0.1);
}

.upload h2 {
  text-align: center;
  margin-bottom: 30px;
  color: #333;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: #333;
}

.form-group input,
.form-group textarea,
.form-group select {
  width: 100%;
  padding: 12px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 16px;
  transition: border-color 0.3s;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
  outline: none;
  border-color: #007bff;
}

.file-info {
  margin-top: 8px;
  font-size: 14px;
  color: #666;
}

.error {
  background: #f8d7da;
  color: #721c24;
  padding: 10px;
  border-radius: 4px;
  margin-bottom: 20px;
  font-size: 14px;
}

.success {
  background: #d4edda;
  color: #155724;
  padding: 10px;
  border-radius: 4px;
  margin-bottom: 20px;
  font-size: 14px;
}

.submit-btn {
  width: 100%;
  padding: 12px;
  background: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 16px;
  cursor: pointer;
  transition: background-color 0.3s;
}

.submit-btn:hover:not(:disabled) {
  background: #0056b3;
}

.submit-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
</style>
