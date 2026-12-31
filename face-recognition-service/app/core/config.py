from pydantic_settings import BaseSettings


class Settings(BaseSettings):
    environment: str = "development"
    cors_origins: list[str] = ["http://localhost:3000"]
    insightface_model: str = "buffalo_l"
    similarity_threshold: float = 0.45
    model_root: str = "~/.insightface"

    class Config:
        env_file = ".env"
        extra = "ignore"


settings = Settings()
