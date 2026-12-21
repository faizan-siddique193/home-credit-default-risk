import pandas as pd
import pytest

from hashlib import sha256
from pathlib import Path

from dataset.prepare import public_sample, sample_rows


def test_stratified_sample_is_repeatable_and_preserves_schema():
    frame = pd.DataFrame({
        "SK_ID_CURR": range(100), "TARGET": [0] * 90 + [1] * 10, "AMT_CREDIT": 500
    })
    subset = sample_rows(frame, size=20)
    pd.testing.assert_frame_equal(subset, sample_rows(frame, size=20))
    assert subset.columns.equals(frame.columns)
    assert subset.TARGET.value_counts().to_dict() == {0: 18, 1: 2}
    assert subset.SK_ID_CURR.is_unique
    with pytest.raises(ValueError, match="TARGET"):
        sample_rows(frame.drop(columns="TARGET"), size=20)


def test_published_sample_is_a_lossless_expansion_of_counts():
    root = Path(__file__).resolve().parents[1] / "dataset"
    path = root / "sample.csv"
    assert sha256(path.read_bytes()).hexdigest() == (
        "a27fc47ad7744ae0b2716724b6f5e2e289e1f9a41923bd51b88ad7564d99c25f"
    )
    data = pd.read_csv(path)
    assert list(data) == ["credit_band", "TARGET"]
    assert len(data) == 1000 and not data.isna().any().any()
    assert data.TARGET.value_counts().to_dict() == {0: 919, 1: 81}
    grouped = data.groupby(["credit_band", "TARGET"], sort=False).size()
    assert len(grouped) == 6 and grouped.min() >= 20
    pd.testing.assert_frame_equal(
        grouped.reset_index(name="applications"), pd.read_csv(root / "sample_counts.csv")
    )


def test_public_sample_boundaries_and_small_group_guard():
    frame = pd.DataFrame({
        "AMT_CREDIT": [299999, 300000, 600000] * 40,
        "TARGET": [0, 1] * 60,
    })
    counts = public_sample(frame)
    assert counts.applications.tolist() == [20] * 6
    with pytest.raises(ValueError, match="Too few"):
        public_sample(frame.iloc[1:])
