"use client";

import { useEffect, useRef, useState, type ChangeEvent } from "react";
import {
  applicantFieldGroups,
  emptyApplicantForm,
  inputsForMode,
  sampleApplicantForm,
  toApplicantPayload,
  validateApplicantField,
  validateApplicantForm,
  type ApplicantField,
  type ApplicantFieldName,
  type ApplicantFormErrors,
  type ApplicantFormValues,
} from "@/lib/applicant-form";
import { ApiError, apiRequest } from "@/lib/api-client";
import { ScoreResultPanel } from "@/components/score-result-panel";
import type { ScoreResult } from "@/lib/score-types";

export function ApplicantScoring({ compare = false }: { compare?: boolean }) {
  const [mode, setMode] = useState<ScoreResult["variant"] | "compare">(compare ? "compare" : "standard");
  const [comparison, setComparison] = useState<ScoreResult | null>(null);
  const [values, setValues] =
    useState<ApplicantFormValues>(emptyApplicantForm);
  const [errors, setErrors] = useState<ApplicantFormErrors>({});
  const [notice, setNotice] = useState("");
  const [scoreError, setScoreError] = useState("");
  const [result, setResult] = useState<ScoreResult | null>(null);
  const [isScoring, setIsScoring] = useState(false);
  const inputRefs = useRef<
    Partial<Record<ApplicantFieldName, HTMLInputElement | HTMLSelectElement>>
  >({});

  const feedback = useRef<HTMLDivElement>(null);
  useEffect(() => {
    if (result || scoreError) {
      feedback.current?.focus({ preventScroll: true });
      feedback.current?.scrollIntoView({ block: "start" });
    }
  }, [result, scoreError]);

  function updateField(
    name: ApplicantFieldName,
    event: ChangeEvent<HTMLInputElement | HTMLSelectElement>,
  ) {
    const value = event.currentTarget.value;
    setValues((current) => ({ ...current, [name]: value }));
    setErrors((current) => ({ ...current, [name]: undefined }));
    setNotice("");
    setScoreError("");
    setResult(null);
    setComparison(null);
  }

  function handleBlur(name: ApplicantFieldName) {
    const error = validateApplicantField(name, values[name]);
    setErrors((current) => ({ ...current, [name]: error }));
  }

  function getScoreError(error: unknown): string {
    if (error instanceof ApiError) {
      const body = error.body;
      if (
        body &&
        typeof body === "object" &&
        "detail" in body &&
        typeof body.detail === "string"
      ) {
        return body.detail;
      }
      return error.message;
    }
    if (error instanceof TypeError) {
      return "The backend is unavailable. Check that the API is running, then try again.";
    }
    return "The prediction request could not be completed. Try again.";
  }

  async function handleSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setNotice("");
    setScoreError("");
    setResult(null);
    setComparison(null);
    const inputs = inputsForMode(values, mode);
    const nextErrors = validateApplicantForm(inputs);
    setErrors(nextErrors);
    const firstInvalidField = applicantFieldGroups
      .flatMap((group) => group.fields)
      .find((field) => nextErrors[field.name]);

    if (firstInvalidField) {
      requestAnimationFrame(() => inputRefs.current[firstInvalidField.name]?.focus());
      return;
    }

    setIsScoring(true);
    try {
      const applicant = toApplicantPayload(inputs);
      if (mode === "compare") {
        const pair = await apiRequest<Record<ScoreResult["variant"], ScoreResult>>(
          "/predict/compare",
          { method: "POST", body: JSON.stringify({ applicant }) },
        );
        setResult(pair.standard);
        setComparison(pair.thin_file);
        return;
      }
      const score = await apiRequest<ScoreResult>(
        "/predict",
        {
          method: "POST",
          body: JSON.stringify({ variant: mode, applicant }),
        },
      );
      setResult(score);
    } catch (error) {
      setScoreError(getScoreError(error));
    } finally {
      setIsScoring(false);
    }
  }

  function resetForm() {
    setValues(emptyApplicantForm);
    setErrors({});
    setNotice("");
    setScoreError("");
    setResult(null);
    setComparison(null);
  }

  function loadSample() {
    setValues(sampleApplicantForm);
    setErrors({});
    setScoreError("");
    setResult(null);
    setComparison(null);
    setNotice("Synthetic sample loaded. Do not enter real personal information.");
  }

  function renderField(field: ApplicantField) {
    const error = errors[field.name];
    const hintId = `${field.name}-hint`;
    const errorId = `${field.name}-error`;
    const describedBy = error ? `${hintId} ${errorId}` : hintId;

    return (
      <div className="form-field" key={field.name}>
        <label htmlFor={field.name}>
          <span>{field.label}</span>

          {field.required && <span className="required-label">Required</span>}
        </label>
        {field.type === "select" ? (
          <select
            aria-describedby={describedBy}
            aria-invalid={Boolean(error)}
            id={field.name}
            name={field.name}
            onBlur={() => handleBlur(field.name)}
            onChange={(event) => updateField(field.name, event)}
            ref={(element) => {
              inputRefs.current[field.name] = element ?? undefined;
            }}
            value={values[field.name]}
          >
            <option value="">Select an option</option>
            {field.options.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
        ) : (
          <input
            aria-describedby={describedBy}
            aria-invalid={Boolean(error)}
            id={field.name}
            max={field.max}
            min={field.min}
            name={field.name}
            onBlur={() => handleBlur(field.name)}
            onChange={(event) => updateField(field.name, event)}
            ref={(element) => {
              inputRefs.current[field.name] = element ?? undefined;
            }}
            step={field.step}
            disabled={mode === "thin_file" && field.name === "EXT_SOURCE_1"}
            type="number"
            value={values[field.name]}
          />
        )}
        <span className="field-hint" id={hintId}>
          {field.hint}
        </span>
        {error && (
          <span className="field-error" id={errorId}>
            {error}
          </span>
        )}
      </div>
    );
  }

  const errorCount = Object.values(errors).filter(Boolean).length;

  return (
    <div className="score-page">
      <header className="page-heading">
        <p className="eyebrow">APPLICANT SCORING</p>
        <h1>{compare ? "Compare scoring modes" : "Score an applicant"}</h1>
        <p>Use synthetic data only. These estimates are for research and cannot determine credit eligibility.</p>
        <details className="model-note">
          <summary>How accurate is the short form?</summary>
          <p>The standard form achieved 0.691 ROC-AUC and 0.175 average precision.
            The full model reached 0.759 and 0.251. Both form models missed many defaults at the 50% threshold.</p>
        </details>
      </header>

      <div className="score-layout">
        <div className="score-form-column">
          <form className="applicant-form" noValidate onSubmit={handleSubmit}>
            {errorCount > 0 && (
              <div className="form-error-summary" role="alert">
                {errorCount === 1
                  ? "Please correct the highlighted field. Focus moved to the first error."
                  : `Please correct the ${errorCount} highlighted fields. Focus moved to the first error.`}
              </div>
            )}

            {scoreError && (
              <div ref={feedback} tabIndex={-1} className="form-error-summary" role="alert">
                {scoreError}
              </div>
            )}

            <fieldset disabled={isScoring}>
              <legend className="sr-only">Scoring options</legend>
              <div className="score-toolbar">
              <label htmlFor="mode-choice">Scoring mode</label>
              <button type="button" className="button button-secondary" onClick={loadSample}>Load sample applicant</button>
              <select id="mode-choice" aria-label="Scoring mode" value={mode} onChange={(event) => {
                setMode(event.target.value as typeof mode);
                setErrors({});
                setResult(null);
                setComparison(null);
                setScoreError("");
              }}>
                <option value="standard">Standard</option>
                <option value="thin_file">Thin-file (ignores external score)</option>
                <option value="compare">Compare both modes</option>
              </select>
              </div>
              {notice && <div className="form-notice" role="status">{notice}</div>}
            {applicantFieldGroups.map((group) => (
              <fieldset className="field-group" key={group.title}>
                <legend>{group.title}</legend>
                <p className="field-group-description">{group.description}</p>
                <div className="form-field-grid">{group.fields.map(renderField)}</div>
              </fieldset>
            ))}

            <div className="form-actions">
              <button
                className="button button-primary"
                disabled={isScoring}
                type="submit"
              >
                {isScoring ? "Requesting score…" : "Score applicant"}
              </button>
              <button
                className="button button-secondary"
                onClick={resetForm}
                type="button"
              >
                Reset
              </button>

            </div>

            </fieldset>
          </form>
          <p className="form-footnote">
            Age and gender are optional sensitive attributes. They are included
            to support the project&apos;s documented fairness-aware research.
          </p>
        </div>
        <div className={comparison ? "comparison-results" : "single-result"} ref={result ? feedback : undefined} role="region" aria-label="Scoring results" tabIndex={-1}>
          <ScoreResultPanel result={result} />
          {comparison && result && <>
            <p className="comparison-difference">Thin-file minus standard: {((comparison.default_probability - result.default_probability) * 100).toFixed(2)} percentage points.</p>
            <ScoreResultPanel result={comparison} />
          </>}
        </div>
      </div>
    </div>
  );
}
