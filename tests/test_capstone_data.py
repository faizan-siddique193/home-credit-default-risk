"""Keep the public aggregate and synthetic example aligned with their sources."""
import csv
import json
from pathlib import Path

from scripts.check_compose import SAMPLE

ROOT = Path(__file__).resolve().parents[1]


def test_counts_match_saved_split():
    source = json.loads((ROOT / "reports/splits/v1/split_metadata.json").read_text())
    with (ROOT / "dataset/target_counts.csv").open(newline="") as stream:
        rows = list(csv.DictReader(stream))
    assert rows == [
        {"split": split, "TARGET": label, "applications": str(count)}
        for key, split in (("train", "train"), ("test", "holdout"))
        for label, count in source[key + "_target_counts"].items()
    ]
    assert sum(int(row["applications"]) for row in rows) == source["row_count"]


def test_synthetic_payload_matches_compose():
    payload = json.loads((ROOT / "dataset/synthetic_request.json").read_text())
    assert payload == {"variant": "standard", "applicant": SAMPLE}
