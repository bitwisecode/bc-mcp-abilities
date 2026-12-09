#!/usr/bin/env python3
"""Stage exactly the approved public release files (never the private modules)."""
from pathlib import Path
import shutil

ROOT = Path(__file__).resolve().parents[1]
SLUG = "bitwisecode-agent-tools-for-mcp"
INCLUDES = {
    "class-bc-mcp-abilities.php",
    "class-bc-mcp-abilities-admin.php",
    "class-bc-mcp-abilities-audit.php",
    "class-bc-mcp-abilities-connections.php",
    "class-bc-mcp-abilities-elementor-agent.php",
    "class-bc-mcp-abilities-elementor.php",
    "class-bc-mcp-abilities-integrations.php",
    "class-bc-mcp-abilities-oauth.php",
    "class-bc-mcp-abilities-performance.php",
    "class-bc-mcp-abilities-release-integrations.php",
    "class-bc-mcp-abilities-server.php",
    "class-bc-mcp-abilities-taxonomies.php",
    "class-bc-mcp-abilities-ui.php",
    "class-bc-mcp-abilities-woocommerce.php",
}
FILES = {f"{SLUG}.php", "readme.txt", "LICENSE", "uninstall.php",
         "assets/admin.css", "assets/admin.js"}
FILES.update(f"includes/{name}" for name in INCLUDES)
actual = {p.name for p in (ROOT / "includes").glob("*.php")}
if actual != INCLUDES:
    raise SystemExit(f"Unexpected include manifest: {actual ^ INCLUDES}")
target = ROOT / "dist" / SLUG
if target.exists():
    shutil.rmtree(target)
for name in sorted(FILES):
    source = ROOT / name
    if not source.is_file() or source.is_symlink():
        raise SystemExit(f"Missing or unsafe release file: {name}")
    output = target / name
    output.parent.mkdir(parents=True, exist_ok=True)
    shutil.copyfile(source, output)
header = (target / f"{SLUG}.php").read_text()
readme = (target / "readme.txt").read_text()
for required in ("Plugin Name: BitwiseCode Agent Tools for MCP", f"Text Domain: {SLUG}", "Version: 1.0.0"):
    if required not in header:
        raise SystemExit(f"Incorrect plugin header: {required}")
for required in ("=== BitwiseCode Agent Tools for MCP ===", "Stable tag: 1.0.0", "Tested up to: 7.2"):
    if required not in readme:
        raise SystemExit(f"Incorrect readme header: {required}")
if {p.relative_to(target).as_posix() for p in target.rglob("*") if p.is_file()} != FILES:
    raise SystemExit("Staged file manifest mismatch")
print(f"Verified {len(FILES)} public release files in {target}")
