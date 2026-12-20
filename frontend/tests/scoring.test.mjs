import test from "node:test";
import assert from "node:assert/strict";
import { inputsForMode, sampleApplicantForm as sample, toApplicantPayload, validateApplicantForm } from "../src/lib/applicant-form.ts";
import { apiRequest, ApiError } from "../src/lib/api-client.ts";

test("invalid amounts and external scores are rejected", () => {
  assert.deepEqual(validateApplicantForm(sample), {});
  const errors = validateApplicantForm({ ...sample, AMT_CREDIT: "-1", EXT_SOURCE_1: "2" });
  assert.ok(errors.AMT_CREDIT);
  assert.ok(errors.EXT_SOURCE_1);
});

test("standard form converts amounts and years to model units", () => {
  const payload = toApplicantPayload(inputsForMode(sample, "standard"));
  assert.equal(Object.keys(payload).length, 14);
  assert.equal(payload.AMT_CREDIT, 500000);
  assert.equal(payload.DAYS_EMPLOYED, -1461);
  assert.equal(payload.EXT_SOURCE_1, 0.62);
});

test("thin-file omits the score without losing it for comparison", () => {
  assert.equal(toApplicantPayload(inputsForMode(sample, "thin_file")).EXT_SOURCE_1, null);
  assert.equal(toApplicantPayload(inputsForMode(sample, "compare")).EXT_SOURCE_1, 0.62);
});

test("API errors preserve the response status and validation detail", async (t) => {
  const body = { detail: "Invalid features" };
  t.mock.method(globalThis, "fetch", async () => Response.json(body, { status: 422 }));
  await assert.rejects(apiRequest("/predict"), (error) => {
    assert.ok(error instanceof ApiError);
    assert.equal(error.status, 422);
    assert.deepEqual(error.body, body);
    return true;
  });
});
