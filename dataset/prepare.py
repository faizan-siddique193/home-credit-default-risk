"""Validate the original competition tables and prepare a local stratified subset."""

import argparse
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


def public_sample(sample):
    """Retain only broad credit bands and class counts, never applicant IDs."""
    if sample["AMT_CREDIT"].isna().any() or not sample["TARGET"].isin([0, 1]).all():
        raise ValueError("Credit amounts and binary labels are required")
    bands = pd.cut(
        sample["AMT_CREDIT"], [-float("inf"), 300000, 600000, float("inf")],
        labels=["under_300000", "300000_to_599999", "600000_plus"], right=False,
    )
    grouped = sample.groupby([bands.rename("credit_band"), "TARGET"], observed=False)
    counts = grouped.size().reset_index(name="applications")
    if counts["applications"].min() < 20:
        raise ValueError("Too few applications in a public group")
    return counts


def write_projection(sample, directory):
    counts = public_sample(sample)
    # Expand the histogram in fixed order so no original row ordering survives.
    projection = counts.loc[counts.index.repeat(counts["applications"]), ["credit_band", "TARGET"]]
    for frame, name in [(counts, "sample_counts.csv"), (projection, "sample.csv")]:
        path = directory / name
        frame.to_csv(path, index=False, lineterminator="\n")
        print(name, hashlib.sha256(path.read_bytes()).hexdigest())


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--source", type=Path, default=ROOT / "data")
    args = parser.parse_args()
    metadata = json.loads((ROOT / "reports/splits/v1/split_metadata.json").read_text())
    columns = pd.read_csv(ROOT / "dataset/data_dictionary.csv")["column"].tolist()
    for name, rows in [("train", metadata["row_count"]), ("test", 48744)]:
        path = args.source / f"application_{name}.csv"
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
    output.parent.mkdir(exist_ok=True)
    sample.to_csv(output, index=False, lineterminator="\n")
    print(output, sample.shape, sample.TARGET.value_counts().to_dict())
    write_projection(sample, ROOT / "dataset")


if __name__ == "__main__":
    main()
