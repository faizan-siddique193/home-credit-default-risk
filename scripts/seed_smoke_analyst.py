"""Legacy smoke-test analyst seeder (no-op while API routes are public)."""
import os

if os.environ.get("DISPOSABLE_SMOKE_TEST") != "1":
    raise SystemExit("Requires a disposable test database")

print("API routes are public; analyst seeding is not required.")
