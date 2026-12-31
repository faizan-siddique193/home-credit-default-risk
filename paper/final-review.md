# Manuscript review

The project plan targets IEEE Transactions on Computational Social Systems. This draft uses IEEEtran journal mode for a regular paper. The journal’s [author instructions](https://www.ieeesmc.org/publications/transactions-on-computational-social-systems/information-for-authors/) specify a two-column US Letter manuscript, a 100–250 word abstract, numbered references, and separate sheets for footnotes and captions. The original lab PDF could not be found at the supplied path. Verify any separate instructor requirements before submission.

## Evidence and interpretation

- The full and reduced confusion matrices in reports/model_selection/v1/feature_variant_comparison.csv show 90 versus 2 true positives among 4,965 positive cases. Similar accuracy conceals the difference.
- The standard and reduced form results in reports/app_input_model/v1/app_input_holdout_metrics.json come from different input sets. Their AP difference cannot isolate external scores.
- The corrected intervals in reports/significance/v1/paired_significance_summary.csv concern six paired training folds. No paired uncertainty estimate was established here for the main feature ablation.
- The project log documents holdout involvement in model choice. A new independent test and a prespecified threshold would strengthen the evidence. The available test table lacks labels.
- The deployment evidence is historical. The public IP was released. Do not reuse old links.

## Before external submission

Confirm affiliation and funding on the footnote sheet and review the AI assistance disclosure. Check institutional originality requirements. For a stronger journal submission, expand the comparison with recent work on credit information access and validate on a genuinely sparse-history cohort. Current claims apply only to simulated removal. This review used stored results and did not retrain models.

## Overleaf verification

The [revised Overleaf project](https://www.overleaf.com/project/6b362ea8323f9be3dbe7555b) produced the committed PDF. All five US Letter pages were rendered and reviewed. The first three pages use two columns, with references starting in the right column on page three. The last two sheets contain the footnotes and figure caption. The ZIP was rebuilt locally from the matching source. A second compilation matched the extracted text page by page after ignoring whitespace and U+FFFE extraction markers.
