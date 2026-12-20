import test from "node:test";
import assert from "node:assert/strict";
test("frontend isolation probe", () => assert.fail("Intentional frontend isolation probe"));
