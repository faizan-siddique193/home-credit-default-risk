"""Validate the original competition tables and prepare a local stratified subset."""

import hashlib
import json
from pathlib import Path

import pandas as pd
from sklearn.model_selection import train_test_split

from src.ml.preprocessing import prepare_features_target

ROOT = Path(__file__).resolve().parents[1]


def sample_rows(frame, size=1000, seed=42):
    _, target = prepare_features_target(frame)
    subset, _ = train_test_split(
        frame, train_size=size, random_state=seed, stratify=target
    )
    return subset.sort_values("SK_ID_CURR").reset_index(drop=True)


def main():
    metadata = json.loads((ROOT / "reports/splits/v1/split_metadata.json").read_text())
    columns = pd.read_csv(ROOT / "dataset/data_dictionary.csv")["column"].tolist()
    for name, rows in [("train", metadata["row_count"]), ("test", 48744)]:
        path = ROOT / f"data/application_{name}.csv"
        if not path.is_file():
            raise SystemExit(f"Missing {path}. See dataset/README.md.")
        with path.open("rb") as source:
            digest = hashlib.file_digest(source, "sha256").hexdigest()
        print(path.name, path.stat().st_size, "bytes", digest)
        if name == "train" and digest != metadata["source_sha256"]:
            raise SystemExit("Training CSV differs from the saved experiment.")
        expected = [c for c in columns if name == "train" or c != "TARGET"]
        frame = pd.read_csv(path)
        if list(frame.columns) != expected or len(frame) != rows:
            raise SystemExit(f"Unexpected schema or row count in {path.name}")
        ids = frame["SK_ID_CURR"]
        if ids.isna().any() or not ids.is_unique:
            raise SystemExit(f"Invalid identifiers in {path.name}")
        if name == "train":
            train_ids = pd.Index(ids)
            sample = sample_rows(frame)
        elif ids.isin(train_ids).any():
            raise SystemExit("Overlapping train and test identifiers.")
    output = ROOT / "data/application_sample.csv"
    sample.to_csv(output, index=False, lineterminator="\n")
    print(output, sample.shape, sample.TARGET.value_counts().to_dict())


if __name__ == "__main__":
    main()
