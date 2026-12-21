# Home Credit application data

## Public sample

[Download sample.csv](sample.csv) or inspect the [six group counts](sample_counts.csv).
The original labeled file is 166,133,370 bytes. A stratified draw with seed 42
selected 1,000 of 307,511 applications before the public transformation.
The sample has 919 negatives and 81 positives (8.1%). It was prepared separately
from the research split and is suitable for teaching grouping and prevalence.

| AMT_CREDIT in source units | TARGET = 0 | TARGET = 1 |
|---|---:|---:|
| Below 300,000 | 264 | 20 |
| 300,000 to below 600,000 | 276 | 32 |
| At least 600,000 | 379 | 29 |

The public CSV expands each credit-band and outcome count into identical rows.
It contains exactly the information in the six counts. It preserves no source
order, identifiers, demographics, exact amounts or other application fields.
Do not deduplicate it. It cannot reproduce the full model or identify a source
record. TARGET = 1 denotes recorded payment difficulty.

SHA-256 of the LF-terminated sample.csv is
`a27fc47ad7744ae0b2716724b6f5e2e289e1f9a41923bd51b88ad7564d99c25f`.

## Other published data

[Target counts](target_counts.csv) preserve the actual train and holdout class
counts for all 307,511 labeled applications. They come from the
[saved split](../reports/splits/v1/split_metadata.json). The test in
[tests/test_capstone_data.py](../tests/test_capstone_data.py) checks each cell.

[Example API request](synthetic_request.json) contains the synthetic
14-field applicant used by the Compose test. It can be posted to
`/api/predict` with an authenticated session. It has no ground-truth label.
The synthetic request is independent of the teaching sample.

## Reproduce the labeled sample locally

Obtain the two original CSVs from [Home Credit Default Risk](https://www.kaggle.com/competitions/home-credit-default-risk/data) under the competition access terms. Extract them unchanged into the ignored root `data/` directory. The [dictionary](data_dictionary.csv) documents all 122 training columns. The unlabeled test file has 121 columns.

From the repository root using Python 3.13 and the project environment run

```sh
python -m pip install -r requirements-dev.txt
python -m dataset.prepare
python -m pytest tests/test_dataset_prepare.py tests/test_ml_preprocessing.py tests/test_ml_splits.py -q
```

The script prints byte sizes and SHA-256 hashes, checks the training hash against [split metadata](../reports/splits/v1/split_metadata.json), validates row counts (307,511 and 48,744), headers and disjoint unique IDs, and writes 1,000 labeled rows to `data/application_sample.csv`. It stratifies by TARGET with seed 42 and prints class counts. This full-width sample remains local and ignored by Git. The script then writes
the two public files above, rejecting groups smaller than 20. Use
`python -m dataset.prepare --source PATH` to read the two original files
from another directory. The public outputs contain only derived statistics.
No raw-data redistribution license is implied.

The research baseline is Yang et al. (2025), *Interpretable Credit Default Prediction with Ensemble Learning and SHAP*, arXiv 2505.20815. CreditLens evaluates leakage-safe preprocessing and thin-file robustness. [Preprocessing](../src/ml/preprocessing.py) removes the identifier and target, handles the employment sentinel and imputes missing values within training folds. The saved experiment uses a stratified 80/20 split with seed 42. See the [research draft](../paper/draft.md) for reconstruction limits and the root README for training commands.
