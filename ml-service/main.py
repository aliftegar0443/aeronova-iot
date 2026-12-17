from collections import defaultdict
from datetime import datetime
from typing import Literal

import joblib
import numpy as np
import uvicorn
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

from train_models import MODEL_DIR, _forecast_features, train_models


MODEL_PATHS = {
    "air_classifier": MODEL_DIR / "air_classifier.joblib",
    "pollution_forecaster": MODEL_DIR / "pollution_forecaster.joblib",
    "anomaly_detector": MODEL_DIR / "anomaly_detector.joblib",
}


def _load_models() -> tuple[object, dict[str, object], object]:
    if not all(path.is_file() for path in MODEL_PATHS.values()):
        train_models()

    air_model = joblib.load(MODEL_PATHS["air_classifier"])
    forecasters = joblib.load(MODEL_PATHS["pollution_forecaster"])
    anomaly_model = joblib.load(MODEL_PATHS["anomaly_detector"])

    if (
        getattr(air_model, "n_features_in_", None) != 3
        or getattr(anomaly_model, "n_features_in_", None) != 3
    ):
        train_models()
        air_model = joblib.load(MODEL_PATHS["air_classifier"])
        forecasters = joblib.load(MODEL_PATHS["pollution_forecaster"])
        anomaly_model = joblib.load(MODEL_PATHS["anomaly_detector"])

    return air_model, forecasters, anomaly_model


air_classifier, pollution_forecasters, anomaly_detector = _load_models()
app = FastAPI(title="AeroNova ML Service")


class SensorReading(BaseModel):
    kadar_asap: float
    suhu: float
    kelembapan: float


class HistoryReading(BaseModel):
    kadar_asap: float
    suhu: float
    kelembapan: float
    waktu: str
    waktu_mulai: str = ""
    waktu_selesai: str = ""
    durasi_detik: float = Field(default=0, ge=0)


class ForecastRequest(BaseModel):
    history: list[HistoryReading]


class AnomalyLog(BaseModel):
    jam: int = Field(ge=0, le=23)
    kadar_asap: float
    aksi_kipas: str


class AnomalyRequest(BaseModel):
    current: SensorReading
    logs: list[AnomalyLog] = Field(default_factory=list)


class ClassificationResponse(BaseModel):
    status_kategori: str
    skor_kesehatan: float
    confidence: float
    alasan_singkat: str


class ForecastResponse(BaseModel):
    prediksi_15_menit: float
    prediksi_30_menit: float
    tren: Literal["Naik", "Stabil", "Turun"]
    rekomendasi_dini: str


class RecommendedSchedule(BaseModel):
    jam_mulai: int
    jam_selesai: int
    alasan: str


class AnomalyResponse(BaseModel):
    is_anomaly: bool
    pesan_anomali: str
    rekomendasi_jadwal: RecommendedSchedule


def _reading_values(reading: SensorReading) -> list[float]:
    return [
        reading.kadar_asap,
        reading.suhu,
        reading.kelembapan,
    ]


def _duration_seconds(reading: HistoryReading) -> float:
    if reading.durasi_detik > 0:
        return reading.durasi_detik

    if reading.waktu_mulai and reading.waktu_selesai:
        try:
            start = datetime.fromisoformat(reading.waktu_mulai.replace("Z", "+00:00"))
            end = datetime.fromisoformat(reading.waktu_selesai.replace("Z", "+00:00"))
            return max(1.5, (end - start).total_seconds())
        except (TypeError, ValueError):
            pass

    return 1.5


def _resample_recent_smoke(history: list[HistoryReading]) -> np.ndarray:
    readings = np.asarray([reading.kadar_asap for reading in history], dtype=float)
    durations = np.asarray([_duration_seconds(reading) for reading in history], dtype=float)
    total_duration = float(durations.sum())
    window_start = max(0.0, total_duration - 15.0)
    window_duration = total_duration - window_start
    positions = window_start + (np.arange(10, dtype=float) + 0.5) * window_duration / 10
    indices = np.searchsorted(np.cumsum(durations), positions, side="left")

    return readings[np.clip(indices, 0, len(readings) - 1)]


@app.post(
    "/predict/classification",
    response_model=ClassificationResponse,
)
def predict_classification(reading: SensorReading) -> ClassificationResponse:
    values = np.asarray([_reading_values(reading)], dtype=float)
    probabilities = air_classifier.predict_proba(values)[0]
    predicted_index = int(np.argmax(probabilities))
    category = str(air_classifier.classes_[predicted_index])
    confidence = float(probabilities[predicted_index])

    health_scores = {
        "Aman": 100,
        "Pengap / Lembap": 72,
        "Waspada Asap": 45,
        "Berbahaya": 15,
    }
    score = sum(
        float(probability) * health_scores[str(label)]
        for label, probability in zip(air_classifier.classes_, probabilities)
    )
    reasons = {
        "Aman": "Kadar asap dan kondisi sensor menunjukkan udara relatif aman.",
        "Pengap / Lembap": "Kelembapan atau suhu tinggi dapat membuat ruangan terasa pengap.",
        "Waspada Asap": "Kadar asap meningkat; tingkatkan ventilasi dan pantau sensor.",
        "Berbahaya": "Kadar asap sangat tinggi; segera aktifkan kipas dan batasi paparan.",
    }

    return ClassificationResponse(
        status_kategori=category,
        skor_kesehatan=round(float(score), 1),
        confidence=round(confidence, 4),
        alasan_singkat=reasons[category],
    )


@app.post("/predict/forecast", response_model=ForecastResponse)
def predict_forecast(request: ForecastRequest) -> ForecastResponse:
    if not request.history:
        raise HTTPException(
            status_code=422,
            detail="history deve conter setidaknya satu pembacaan sensor.",
        )

    smoke_readings = _resample_recent_smoke(request.history[-10:])

    features = _forecast_features(smoke_readings.reshape(1, 10))
    current_level = float(smoke_readings[-1])
    prediction_15 = float(
        np.clip(
            pollution_forecasters["15_minutes"].predict(features)[0],
            0,
            3000,
        )
    )
    prediction_30 = float(
        np.clip(
            pollution_forecasters["30_minutes"].predict(features)[0],
            0,
            3000,
        )
    )
    difference = prediction_30 - current_level
    margin = max(25.0, current_level * 0.03)

    if difference > margin:
        trend: Literal["Naik", "Stabil", "Turun"] = "Naik"
        recommendation = (
            "Polusi diperkirakan meningkat; aktifkan kipas dan pantau kadar asap."
        )
    elif difference < -margin:
        trend = "Turun"
        recommendation = "Polusi diperkirakan menurun; lanjutkan pemantauan sensor."
    else:
        trend = "Stabil"
        recommendation = "Polusi diperkirakan stabil; pertahankan ventilasi saat ini."

    if prediction_15 >= 1500:
        recommendation = (
            "Kadar polusi diperkirakan tinggi; aktifkan kipas dan batasi paparan."
        )

    return ForecastResponse(
        prediksi_15_menit=round(prediction_15, 1),
        prediksi_30_menit=round(prediction_30, 1),
        tren=trend,
        rekomendasi_dini=recommendation,
    )


def _recommended_schedule(logs: list[AnomalyLog]) -> RecommendedSchedule:
    if not logs:
        return RecommendedSchedule(
            jam_mulai=8,
            jam_selesai=10,
            alasan="Belum ada log sensor; gunakan jadwal awal sambil mengumpulkan data.",
        )

    readings_by_hour: dict[int, list[float]] = defaultdict(list)
    for log in logs:
        readings_by_hour[log.jam].append(log.kadar_asap)

    hourly_averages = {
        hour: sum(readings) / len(readings)
        for hour, readings in readings_by_hour.items()
    }
    peak_hour = max(hourly_averages, key=hourly_averages.get)
    return RecommendedSchedule(
        jam_mulai=(peak_hour - 1) % 24,
        jam_selesai=(peak_hour + 2) % 24,
        alasan=(
            f"Jadwal mencakup periode sekitar jam {peak_hour:02d}, "
            "saat rata-rata kadar asap tertinggi pada log."
        ),
    )


@app.post(
    "/predict/anomaly-schedule",
    response_model=AnomalyResponse,
)
def predict_anomaly_schedule(request: AnomalyRequest) -> AnomalyResponse:
    current = request.current
    values = np.asarray([_reading_values(current)], dtype=float)
    reasons = []

    if current.suhu == 0 and current.kelembapan == 0:
        reasons.append("suhu 0°C dan kelembapan 0% mengindikasikan kemungkinan error sensor")

    if not 0 <= current.kadar_asap <= 3000:
        reasons.append("kadar asap berada di luar rentang sensor")
    if not 15 <= current.suhu <= 45:
        reasons.append("suhu berada di luar rentang sensor")
    if not 20 <= current.kelembapan <= 95:
        reasons.append("kelembapan berada di luar rentang sensor")
    if request.logs:
        previous_levels = [log.kadar_asap for log in request.logs]
        baseline = float(np.median(previous_levels))
        if abs(current.kadar_asap - baseline) > max(1000.0, baseline * 3):
            reasons.append("lonjakan kadar asap tidak wajar dibandingkan log")

    if anomaly_detector.predict(values)[0] == -1:
        reasons.append("kombinasi pembacaan menyimpang dari pola normal")

    return AnomalyResponse(
        is_anomaly=bool(reasons),
        pesan_anomali=(
            "; ".join(reasons)
            if reasons
            else "Pembacaan sensor masih dalam pola normal."
        ),
        rekomendasi_jadwal=_recommended_schedule(request.logs),
    )


if __name__ == "__main__":
    uvicorn.run(app, host="0.0.0.0", port=5001)
