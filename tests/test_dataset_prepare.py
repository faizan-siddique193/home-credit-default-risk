import pandas as pd
import pytest

from dataset.prepare import sample_rows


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
