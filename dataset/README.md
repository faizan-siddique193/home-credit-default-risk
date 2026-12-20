# Home Credit application data

## Published data

[Target counts](target_counts.csv) preserve the actual train and holdout class
counts for all 307,511 labeled applications. They come from the
[saved split](../reports/splits/v1/split_metadata.json). The test in
[tests/test_capstone_data.py](../tests/test_capstone_data.py) checks each cell.

[Example API request](synthetic_request.json) contains the synthetic
14-field applicant used by the Compose test. It can be posted to
`/api/predict` with an authenticated session. It has no ground-truth label.
Neither file substitutes for an authorized sample of applicant rows.

## Reproduce the labeled sample locally

Obtain the two original CSVs from [Home Credit Default Risk](https://www.kaggle.com/competitions/home-credit-default-risk/data) under the competition access terms. Extract them unchanged into the ignored root `data/` directory. The [dictionary](data_dictionary.csv) documents all 122 training columns. The unlabeled test file has 121 columns.

From the repository root using Python 3.13 and the project environment run

```sh
python -m pip install -r requirements-dev.txt
python -m dataset.prepare
python -m pytest tests/test_dataset_prepare.py tests/test_ml_preprocessing.py tests/test_ml_splits.py -q
```

The script prints byte sizes and SHA-256 hashes, checks the training hash against [split metadata](../reports/splits/v1/split_metadata.json), validates row counts (307,511 and 48,744), headers and disjoint unique IDs, and writes 1,000 labeled rows to `data/application_sample.csv`. It stratifies by TARGET with seed 42 and prints class counts. Use the sample for inspection only. Keep raw data private until distribution rights are confirmed. For an eligible file above 100 MB, include the authorized sample under `dataset/` with its counts and checksum. If redistribution is prohibited, obtain course approval for a script-only alternative.

The research baseline is Yang et al. (2025), *Interpretable Credit Default Prediction with Ensemble Learning and SHAP*, arXiv 2505.20815. CreditLens evaluates leakage-safe preprocessing and thin-file robustness. [Preprocessing](../src/ml/preprocessing.py) removes the identifier and target, handles the employment sentinel and imputes missing values within training folds. The saved experiment uses a stratified 80/20 split with seed 42. See the [research draft](../paper/draft.md) for reconstruction limits and the root README for training commands.
