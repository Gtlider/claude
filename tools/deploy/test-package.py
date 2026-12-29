#!/usr/bin/env python3
"""Verify that tracked runtime and secret fixtures never enter a release."""
import pathlib, subprocess, tempfile, tarfile
builder = pathlib.Path(__file__).with_name("build-package.py").resolve()
with tempfile.TemporaryDirectory() as tmp:
    root = pathlib.Path(tmp)
    allowed = ["src/Core/Database.php", "bootstrap/app.php", "public/index.php", "public/css/main.css", "content/blog/first-article.md", "public/google1f62d43a3463429d.html"]
    protected = ["database/database.sqlite", "database/.migrated", "public/uploads/test.php",
                 "storage/test.php", "data/test.php", "public/data/test.php", "public/google-malicious.html", "content/blog/scripts/evil.md", "content/blog/.secret.md", "src/config.php",
                 "src/settings.php", "src/.env", "src/config/private.php", "public/.htaccess"]
    for name in allowed + protected:
        p = root / name
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_text("fixture")
    subprocess.run(["git", "init", "-q"], cwd=root, check=True)
    subprocess.run(["git", "add", "."], cwd=root, check=True)
    subprocess.run(["python3", str(builder)], cwd=root, check=True)
    with tarfile.open(root / "application-code.tar.gz") as archive:
        names = set(archive.getnames())
        assert names == set(allowed), names
    print("PASS: tracked runtime, uploads, configuration and SQLite excluded")
