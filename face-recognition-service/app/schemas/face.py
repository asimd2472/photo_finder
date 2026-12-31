from pydantic import BaseModel, Field


class Face(BaseModel):
    bbox: list[float]
    confidence: float = Field(ge=0, le=1)
    embedding: list[float]


class DetectFacesResponse(BaseModel):
    faces: list[Face]


class SimilarityRequest(BaseModel):
    embedding: list[float]
    threshold: float = Field(default=0.45, ge=0, le=1)


class SimilarityMatch(BaseModel):
    embedding_id: int
    photo_id: int
    similarity: float


class SimilarityResponse(BaseModel):
    matches: list[SimilarityMatch]
