<!-- resources/js/Pages/Acceso/Scanner.vue -->
<template>
  <div class="scanner-container">
    <!-- Video de cámara -->
    <div class="camera-wrap">
      <video ref="videoRef" autoplay muted playsinline></video>
      <canvas ref="canvasRef" style="display:none"></canvas>

      <!-- Overlay de detección -->
      <div class="face-overlay" :class="estadoClase">
        <div class="face-frame">
          <span class="corner tl"></span>
          <span class="corner tr"></span>
          <span class="corner bl"></span>
          <span class="corner br"></span>
        </div>
        <p class="instruccion">{{ instruccion }}</p>
      </div>

      <!-- Flash de resultado -->
      <Transition name="flash">
        <div v-if="resultado" class="resultado-overlay" :class="resultado.tipo">
          <div class="resultado-card">
            <img v-if="resultado.usuario?.foto" :src="resultado.usuario.foto" class="user-photo">
            <div v-else class="user-avatar">👤</div>
            <h2>{{ resultado.usuario?.nombre }}</h2>
            <p class="matricula">{{ resultado.usuario?.matricula }}</p>
            <p class="carrera">{{ resultado.usuario?.carrera }}</p>
            <div class="estado-badge" :class="resultado.tipo">
              {{ resultado.tipo === 'entrada' ? '✅ ENTRADA' : '🚪 SALIDA' }}
            </div>
            <p class="hora">{{ resultado.hora }}</p>
            <p class="confianza">Confianza: {{ resultado.confianza }}</p>
          </div>
        </div>
      </Transition>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import * as faceapi from 'face-api.js'
import axios from 'axios'

const videoRef    = ref(null)
const canvasRef   = ref(null)
const instruccion = ref('Inicializando cámara...')
const estadoClase = ref('neutro')
const resultado   = ref(null)

let stream       = null
let procesando   = false
let frameLoop    = null
let cooldown     = false

onMounted(async () => {
  // Cargar modelos de face-api.js
  await faceapi.nets.tinyFaceDetector.loadFromUri('/models')
  await faceapi.nets.faceLandmark68Net.loadFromUri('/models')
  await iniciarCamara()
  iniciarDeteccion()
})

onUnmounted(() => {
  if (stream) stream.getTracks().forEach(t => t.stop())
  cancelAnimationFrame(frameLoop)
})

async function iniciarCamara() {
  stream = await navigator.mediaDevices.getUserMedia({
    video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: 'user' }
  })
  videoRef.value.srcObject = stream
  instruccion.value = 'Coloca tu rostro en el recuadro'
}

function iniciarDeteccion() {
  const detectar = async () => {
    if (!procesando && !cooldown && videoRef.value?.readyState === 4) {
      const detecciones = await faceapi
        .detectAllFaces(videoRef.value, new faceapi.TinyFaceDetectorOptions())
        .withFaceLandmarks()

      if (detecciones.length === 1) {
        // Un rostro detectado, listo para verificar
        estadoClase.value = 'detectado'
        instruccion.value = 'Rostro detectado ✓'
        await enviarAlServidor(detecciones[0])
      } else if (detecciones.length > 1) {
        estadoClase.value = 'error'
        instruccion.value = 'Solo una persona a la vez'
      } else {
        estadoClase.value = 'neutro'
        instruccion.value = 'Coloca tu rostro en el recuadro'
      }
    }
    frameLoop = requestAnimationFrame(detectar)
  }
  detectar()
}

async function enviarAlServidor(deteccion) {
  procesando = true
  estadoClase.value = 'procesando'
  instruccion.value = 'Verificando identidad...'

  // Capturar frame
  const canvas = canvasRef.value
  canvas.width  = videoRef.value.videoWidth
  canvas.height = videoRef.value.videoHeight
  canvas.getContext('2d').drawImage(videoRef.value, 0, 0)
  const fotoBase64 = canvas.toDataURL('image/jpeg', 0.9)

  try {
    const { data } = await axios.post('/acceso/verificar', {
      foto_base64: fotoBase64,
      landmarks:   deteccion.landmarks.positions,
    })

    if (data.ok) {
      resultado.value = data
      estadoClase.value = 'exitoso'
      cooldown = true
      setTimeout(() => {
        resultado.value = null
        cooldown = false
        estadoClase.value = 'neutro'
      }, 5000)
    } else {
      estadoClase.value = data.tipo === 'suplantacion' ? 'suplantacion' : 'error'
      instruccion.value = data.mensaje
      setTimeout(() => { estadoClase.value = 'neutro' }, 3000)
    }
  } catch (e) {
    instruccion.value = 'Error de conexión'
    estadoClase.value = 'error'
  } finally {
    procesando = false
  }
}
</script>