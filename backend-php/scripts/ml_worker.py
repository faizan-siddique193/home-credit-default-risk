"""Stateless ML inference & schema worker for the PHP CreditLens backend."""

from __future__ import annotations

import json
import os
import sys
from collections.abc import Mapping
from pathlib import Path
from typing import Any

PROJECT_ROOT = Path(__file__).resolve().parents[2]
MODEL_ROOT = Path(os.getenv('MODEL_ROOT') or PROJECT_ROOT / 'models')
if str(PROJECT_ROOT) not in sys.path:
    sys.path.insert(0, str(PROJECT_ROOT))

from backend.app.schemas.score import (  # noqa: E402
    BatchScoreRequest,
    MAX_BATCH_SIZE,
    ScoreRequest,
)
from backend.app.services.model_loader import ModelLoadError, ModelLoader  # noqa: E402
from backend.app.services.scoring import ScoringService  # noqa: E402


def _variant_meta(loader: ModelLoader, variant: str) -> dict[str, Any]:
    metadata = loader.metadata or {}
    variant_meta = metadata.get("variants", {}).get(variant, {})
    return {
        "version": metadata.get("version"),
        "version_label": f"{metadata.get('version')}-{str(variant_meta.get('sha256', ''))[:12]}",
        "sha256": variant_meta.get("sha256"),
        "artifact_file": variant_meta.get("artifact_file"),
        "model": variant_meta.get("model"),
    }


def _handle_schema(payload: Mapping[str, Any]) -> dict[str, Any]:
    variant = payload.get("variant", "standard")
    if variant not in ("standard", "thin_file"):
        raise ValueError("Invalid variant.")

    loader = ModelLoader(MODEL_ROOT / "v1")
    loader.load()
    metadata = loader.metadata
    variants = metadata.get("variants") if isinstance(metadata, Mapping) else None
    model_variant = variants.get(variant) if isinstance(variants, Mapping) else None
    features = model_variant.get("input_features") if isinstance(model_variant, Mapping) else None
    if (
        not isinstance(features, list)
        or not features
        or not all(isinstance(feature, str) and feature for feature in features)
        or len(set(features)) != len(features)
    ):
        raise ModelLoadError("Scoring input schema is temporarily unavailable.")

    model = loader.get(variant)
    calibrated_classifiers = getattr(model, "calibrated_classifiers_", None)
    pipeline = calibrated_classifiers[0].estimator if calibrated_classifiers else model
    preprocessor = pipeline.named_steps["preprocessing"]
    column_transformer = preprocessor.named_steps["column_transformer"]
    transformed_columns = {
        name: columns
        for name, _transformer, columns in column_transformer.transformers_
        if name in {"numeric", "categorical"}
    }
    numeric_after_cleaning = set(transformed_columns["numeric"])
    categorical_features = set(transformed_columns["categorical"])

    derived_numeric = {"AGE_YEARS", "EMPLOYED_YEARS", "DAYS_EMPLOYED_ANOMALY"}
    numeric_features = numeric_after_cleaning - derived_numeric
    numeric_features.update(
        feature for feature in ("DAYS_BIRTH", "DAYS_EMPLOYED") if feature in features
    )
    feature_set = set(features)
    if numeric_features & categorical_features or numeric_features | categorical_features != feature_set:
        raise ModelLoadError("Scoring input schema is temporarily unavailable.")

    return {
        "ok": True,
        "data": {
            "variant": variant,
            "features": features,
            "numeric_features": [f for f in features if f in numeric_features],
            "categorical_features": [f for f in features if f in categorical_features],
            "max_batch_size": MAX_BATCH_SIZE,
        },
    }


def _get_loader(family: str) -> ModelLoader:
    if family == "main":
        loader = ModelLoader(MODEL_ROOT / "v1")
    elif family == "form":
        loader = ModelLoader(MODEL_ROOT / "app_input" / "v1")
    else:
        raise ValueError("Invalid model family.")
    loader.load()
    return loader


def _handle_score(payload: Mapping[str, Any]) -> dict[str, Any]:
    family = payload.get("family", "main")
    variant = payload.get("variant", "standard")
    applicant = payload.get("applicant")
    threshold = float(payload.get("threshold", 0.5))
    if not isinstance(applicant, dict):
        raise ValueError("Applicant payload must be a JSON object.")

    loader = _get_loader(family)
    service = ScoringService(loader)
    result = service.score(ScoreRequest(variant=variant, applicant=applicant), threshold)
    return {
        "ok": True,
        "data": result.model_dump(mode="json"),
        "model_meta": {variant: _variant_meta(loader, variant)},
    }


def _handle_compare(payload: Mapping[str, Any]) -> dict[str, Any]:
    family = payload.get("family", "main")
    applicant = payload.get("applicant")
    threshold = float(payload.get("threshold", 0.5))
    if not isinstance(applicant, dict):
        raise ValueError("Applicant payload must be a JSON object.")

    loader = _get_loader(family)
    service = ScoringService(loader)
    result = service.compare(applicant, threshold)
    return {
        "ok": True,
        "data": result.model_dump(mode="json"),
        "model_meta": {
            "standard": _variant_meta(loader, "standard"),
            "thin_file": _variant_meta(loader, "thin_file"),
        },
    }


def _handle_batch(payload: Mapping[str, Any]) -> dict[str, Any]:
    variant = payload.get("variant", "standard")
    applicants = payload.get("applicants")
    threshold = float(payload.get("threshold", 0.5))
    if not isinstance(applicants, list):
        raise ValueError("Applicants payload must be a list.")

    loader = _get_loader("main")
    service = ScoringService(loader)
    result = service.score_batch(
        BatchScoreRequest(variant=variant, applicants=applicants),
        threshold,
    )
    return {
        "ok": True,
        "data": result.model_dump(mode="json"),
        "model_meta": {variant: _variant_meta(loader, variant)},
    }


def main() -> None:
    try:
        raw = sys.stdin.read()
        payload = json.loads(raw)
        if not isinstance(payload, dict):
            raise ValueError("Worker input must be a JSON object.")
        action = payload.get("action")
        if action == "schema":
            out = _handle_schema(payload)
        elif action == "score":
            out = _handle_score(payload)
        elif action == "compare":
            out = _handle_compare(payload)
        elif action == "batch":
            out = _handle_batch(payload)
        else:
            raise ValueError(f"Unsupported worker action: {action!r}")
    except ValueError as exc:
        out = {"ok": False, "status": 422, "detail": str(exc)}
    except ModelLoadError as exc:
        out = {"ok": False, "status": 503, "detail": str(exc)}
    except Exception as exc:  # pragma: no cover
        out = {"ok": False, "status": 500, "detail": f"ML worker error: {exc}"}

    sys.stdout.write(json.dumps(out))
    sys.stdout.flush()


if __name__ == "__main__":
    main()
