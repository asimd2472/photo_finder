from fastapi import APIRouter, File, HTTPException, UploadFile

from app.schemas.face import DetectFacesResponse, SimilarityRequest, SimilarityResponse
from app.services.face_service import face_service

router = APIRouter()


@router.post("/faces/detect", response_model=DetectFacesResponse)
async def detect_faces(file: UploadFile = File(...)):
    if not file.content_type or not file.content_type.startswith("image/"):
        raise HTTPException(status_code=400, detail="A valid image file is required")

    faces = await face_service.detect_faces(await file.read())
    return DetectFacesResponse(faces=faces)


@router.post("/faces/search", response_model=SimilarityResponse)
async def search_faces(payload: SimilarityRequest):
    matches = await face_service.search(payload.embedding, payload.threshold)
    return SimilarityResponse(matches=matches)
