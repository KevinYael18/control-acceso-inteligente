# facial_service/main.py
from fastapi import FastAPI, HTTPException
from deepface import DeepFace
from silent_face import SilentFaceAntiSpoofing  # Anti-spoofing
import numpy as np
import base64
import cv2

app = FastAPI(title="Facial Recognition Service", version="1.0")

# Modelo ArcFace: mejor precisión (99.82% en LFW benchmark)
MODELO = "ArcFace"
DETECTOR = "retinaface"
UMBRAL_SIMILITUD = 0.68  # Distancia coseno

# ── ENDPOINT 1: Procesar registro ──────────────────────────
@app.post("/registro/procesar")
async def procesar_registro(data: dict):
    """
    Recibe foto base64, valida calidad, liveness y genera embedding
    """
    try:
        # Decodificar imagen
        img = decodificar_base64(data["foto_base64"])

        # 1. Validar calidad de imagen
        calidad = calcular_calidad(img)
        if calidad < 60:
            return {"ok": False, "error": "baja_calidad", "calidad": calidad}

        # 2. Anti-spoofing (detectar foto real vs falsa)
        liveness = SilentFaceAntiSpoofing.predict(img)
        if liveness < 0.85:
            return {"ok": False, "error": "suplantacion_detectada", "liveness": liveness}

        # 3. Generar embedding facial con ArcFace
        resultado = DeepFace.represent(
            img_path=img,
            model_name=MODELO,
            detector_backend=DETECTOR,
            enforce_detection=True
        )

        embedding = resultado[0]["embedding"]  # Vector de 512 dimensiones

        return {
            "ok": True,
            "embedding": embedding,
            "calidad": calidad,
            "liveness": float(liveness),
            "foto_procesada": encodificar_base64(img)
        }

    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))


# ── ENDPOINT 2: Verificar acceso ───────────────────────────
@app.post("/acceso/verificar")
async def verificar_acceso(data: dict):
    """
    Compara embedding del intento con todos los embeddings en BD
    """
    try:
        img_intento = decodificar_base64(data["foto_base64"])

        # Anti-spoofing primero
        liveness = SilentFaceAntiSpoofing.predict(img_intento)
        if liveness < 0.85:
            return {
                "ok": False,
                "resultado": "suplantacion",
                "liveness": float(liveness),
                "mensaje": "Intento de suplantación detectado"
            }

        # Generar embedding del intento
        resultado_intento = DeepFace.represent(
            img_path=img_intento,
            model_name=MODELO,
            detector_backend=DETECTOR,
            enforce_detection=True
        )
        embedding_intento = np.array(resultado_intento[0]["embedding"])

        # Comparar con embeddings recibidos de la BD
        mejor_match = None
        mejor_confianza = 0.0

        for usuario_data in data["embeddings_bd"]:
            embedding_bd = np.array(usuario_data["embedding"])

            # Distancia coseno (ArcFace usa esta métrica)
            distancia = np.dot(embedding_intento, embedding_bd) / (
                np.linalg.norm(embedding_intento) * np.linalg.norm(embedding_bd)
            )
            similitud = float(distancia)

            if similitud > mejor_confianza:
                mejor_confianza = similitud
                mejor_match = usuario_data["id_usuario"]

        if mejor_confianza >= UMBRAL_SIMILITUD:
            return {
                "ok": True,
                "resultado": "autorizado",
                "id_usuario": mejor_match,
                "confianza": mejor_confianza,
                "liveness": float(liveness)
            }
        else:
            return {
                "ok": False,
                "resultado": "no_reconocido",
                "confianza": mejor_confianza,
                "liveness": float(liveness)
            }

    except Exception as e:
        return {"ok": False, "resultado": "error", "detalle": str(e)}


# ── HELPERS ────────────────────────────────────────────────
def decodificar_base64(b64: str):
    datos = base64.b64decode(b64.split(",")[-1])
    arr = np.frombuffer(datos, np.uint8)
    return cv2.imdecode(arr, cv2.IMREAD_COLOR)

def encodificar_base64(img) -> str:
    _, buffer = cv2.imencode(".jpg", img)
    return base64.b64encode(buffer).decode("utf-8")

def calcular_calidad(img) -> float:
    gris = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    laplacian = cv2.Laplacian(gris, cv2.CV_64F).var()
    # Score de nitidez normalizado
    return min(100.0, float(laplacian / 5))