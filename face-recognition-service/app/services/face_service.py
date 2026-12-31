import asyncio
from pathlib import Path

import cv2
import insightface
import numpy as np

from app.core.config import settings
from app.schemas.face import Face


class FaceService:
    def __init__(self) -> None:
        self._model = None

    def _load_model(self):
        if self._model is None:
            model_root = Path(settings.model_root).expanduser()
            model_root.mkdir(parents=True, exist_ok=True)
            self._model = insightface.app.FaceAnalysis(
                name=settings.insightface_model,
                root=str(model_root),
            )
            self._model.prepare(ctx_id=0, det_size=(640, 640))
        return self._model

    async def detect_faces(self, image_bytes: bytes) -> list[Face]:
        def run():
            image_array = np.frombuffer(image_bytes, dtype=np.uint8)
            image = cv2.imdecode(image_array, cv2.IMREAD_COLOR)
            if image is None:
                raise ValueError("Could not decode image")

            faces = self._load_model().get(image)
            return [
                Face(
                    bbox=[float(value) for value in face.bbox],
                    confidence=float(face.det_score),
                    embedding=[float(value) for value in face.normed_embedding],
                )
                for face in faces
            ]

        return await asyncio.to_thread(run)

    async def search(self, embedding: list[float], threshold: float):
        return []


face_service = FaceService()
