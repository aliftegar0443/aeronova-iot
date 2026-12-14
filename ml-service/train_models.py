from pathlib import Path

import joblib
import numpy as np
from sklearn.ensemble import IsolationForest, RandomForestClassifier
from sklearn.linear_model import Ridge


MODEL_DIR = Path(__file__).resolve().parent / "models"
AIR_CLASSES = ("Aman", "Pengap / Lembap", "Waspada Asap", "Berbahaya")


def _forecast_features(histories: np.ndarray) -> np.ndarray:
    positions = np.arange(10, dtype=float)
    centered_positions = positions - positions.mean()
    slopes = histories @ centered_positions / np.square(centered_positions).sum()

    return np.column_stack(
        (
            histories,
            histories.mean(axis=1),
            histories.std(axis=1),
            slopes,
        )
    )


def _train_air_classifier(random_state: int) -> RandomForestClassifier:
    rng = np.random.default_rng(random_state)
    sample_count = 1800
    feature_rows = []
    labels = []

    class_ranges = (
        ((0, 500), (20, 34), (30, 80)),
        ((250, 1100), (23, 40), (65, 95)),
        ((600, 1900), (18, 42), (20, 95)),
        ((1450, 3000), (25, 45), (20, 95)),
    )

    for label, (smoke_range, temperature_range, humidity_range) in zip(
        AIR_CLASSES, class_ranges
    ):
        smoke = rng.uniform(*smoke_range, sample_count)
        temperature = rng.uniform(*temperature_range, sample_count)
        humidity = rng.uniform(*humidity_range, sample_count)
        distance = rng.uniform(2, 200, sample_count)
        feature_rows.append(
            np.column_stack((smoke, temperature, humidity, distance))
        )
        labels.extend([label] * sample_count)

    classifier = RandomForestClassifier(
        n_estimators=160,
        min_samples_leaf=2,
        class_weight="balanced",
        random_state=random_state,
        n_jobs=-1,
    )
    classifier.fit(np.vstack(feature_rows), np.asarray(labels))
    return classifier


def _train_pollution_forecasters(random_state: int) -> dict[str, Ridge]:
    rng = np.random.default_rng(random_state + 1)
    sample_count = 5000
    bases = rng.uniform(10, 2500, sample_count)
    slopes = rng.uniform(-95, 95, sample_count)
    positions = np.arange(10, dtype=float)
    histories = (
        bases[:, None]
        + slopes[:, None] * (positions - 9)
        + rng.normal(0, 65, (sample_count, 10))
    )
    histories = np.clip(histories, 0, 3000)
    latest = histories[:, -1]

    targets = {
        "15_minutes": np.clip(
            latest + slopes * 3 + rng.normal(0, 90, sample_count), 0, 3000
        ),
        "30_minutes": np.clip(
            latest + slopes * 6 + rng.normal(0, 140, sample_count), 0, 3000
        ),
    }
    features = _forecast_features(histories)
    forecasters = {}

    for name, target in targets.items():
        forecaster = Ridge(alpha=4.0)
        forecaster.fit(features, target)
        forecasters[name] = forecaster

    return forecasters


def _train_anomaly_detector(random_state: int) -> IsolationForest:
    rng = np.random.default_rng(random_state + 2)
    sample_count = 6000
    smoke = rng.gamma(shape=2.2, scale=170, size=sample_count)
    temperature = rng.normal(29, 5, sample_count)
    humidity = rng.normal(62, 14, sample_count)
    distance = rng.uniform(2, 200, sample_count)
    normal_readings = np.column_stack(
        (
            np.clip(smoke, 0, 1800),
            np.clip(temperature, 18, 42),
            np.clip(humidity, 25, 92),
            distance,
        )
    )

    detector = IsolationForest(
        n_estimators=160,
        contamination=0.025,
        random_state=random_state,
        n_jobs=-1,
    )
    detector.fit(normal_readings)
    return detector


def train_models() -> None:
    MODEL_DIR.mkdir(parents=True, exist_ok=True)
    random_state = 42

    joblib.dump(
        _train_air_classifier(random_state),
        MODEL_DIR / "air_classifier.joblib",
    )
    joblib.dump(
        _train_pollution_forecasters(random_state),
        MODEL_DIR / "pollution_forecaster.joblib",
    )
    joblib.dump(
        _train_anomaly_detector(random_state),
        MODEL_DIR / "anomaly_detector.joblib",
    )


if __name__ == "__main__":
    train_models()
