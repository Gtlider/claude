#!/usr/bin/env python3
"""Package reviewed application code only; never package runtime/configuration."""
import pathlib, subprocess, tarfile
roots = ("src/", "bootstrap/", "public/css/", "public/js/", "public/assets/", "content/blog/")
extensions = {".php", ".js", ".css", ".svg", ".png", ".jpg", ".jpeg", ".webp", ".woff", ".woff2", ".ttf"}
paths = subprocess.check_output(["git", "ls-files", "-z"]).decode().split("\0")
selected = []
for value in filter(None, paths):
    p = pathlib.Path(value)
    lower = value.lower()
    if not (value.startswith(roots) or value in {"public/index.php", "public/google1f62d43a3463429d.html"}):
        continue
    if value.startswith("content/blog/"):
        if p.parent.as_posix() != "content/blog" or p.suffix != ".md" or p.name.startswith("."):
            continue
    elif value == "public/google1f62d43a3463429d.html":
        pass  # Exact Google Search Console verification file only.
    elif p.suffix.lower() not in extensions:
        continue
    if any(part.startswith(".") or part.lower() in {"config", "configs", "uploads", "storage", "data", "database"} for part in p.parts):
        continue
    if p.name.lower() in {"config.php", "settings.php", "secrets.php"} or ".config." in lower:
        continue
    if p.is_symlink() or not p.is_file():
        raise SystemExit("Unsupported file: " + value)
    selected.append(value)
if "public/index.php" not in selected or "src/Core/Database.php" not in selected:
    raise SystemExit("Incomplete application package")
with tarfile.open("application-code.tar.gz", "w:gz") as archive:
    for value in sorted(selected):
        archive.add(value, arcname=value, recursive=False)
pathlib.Path("application-manifest.txt").write_text("\n".join(sorted(selected)) + "\n")
print(f"Packaged {len(selected)} application files; runtime/configuration omitted.")
