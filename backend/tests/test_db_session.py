import unittest
from pathlib import Path

from sqlalchemy.engine import make_url

from backend.app.db.session import DEFAULT_DATABASE_URL


class DatabaseSessionTests(unittest.TestCase):
    def test_default_sqlite_database_is_anchored_to_project_root(self):
        project_root = Path(__file__).resolve().parents[2]
        database_path = Path(make_url(DEFAULT_DATABASE_URL).database)

        self.assertEqual(database_path, project_root / "creditlens.db")


if __name__ == "__main__":
    unittest.main()
