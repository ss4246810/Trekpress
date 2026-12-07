#!/usr/bin/env python3
"""Generate SESSION-HANDOFF.md from verified manifest, Git and local runtime state."""
import argparse
from datetime import datetime, timezone
import json
from pathlib import Path
import re
import sys
from urllib.parse import urlsplit

from doctor import check_preview_http
from manifest import load_manifest, now_iso
from project import git
from setup import project_paths

ROOT = Path(__file__).resolve().parents[1]
GENERATED_MARKER = '<!-- trekpress-handoff-generated -->'


def extract_notes_section(handoff_path):
    """Preserve existing Decisions & Pending Work notes when regenerating handoff."""
    if not handoff_path.is_file():
        return None
    text = handoff_path.read_text()
    match = re.search(r'## Decisions & Pending Work\s*\n(.*)', text, re.DOTALL)
    if match:
        return match.group(1).strip()
    return None


def archive_legacy_handoff(handoff_path, local_dir):
    if not handoff_path.is_file():
        return None
    text = handoff_path.read_text()
    if GENERATED_MARKER in text or not text.strip():
        return None
    archive_dir = local_dir / 'archive'
    archive_dir.mkdir(mode=0o700, parents=True, exist_ok=True)
    stamp = datetime.now(timezone.utc).strftime('%Y%m%d-%H%M%S')
    archive_path = archive_dir / f'SESSION-HANDOFF-legacy-{stamp}.md'
    archive_path.write_text(text)
    archive_path.chmod(0o600)
    return archive_path


def generate_handoff(root=ROOT, next_step=None, decisions=None, pending_reviews=None, archive_old=True):
    manifest = load_manifest(root)
    if not manifest:
        raise RuntimeError('Missing trekpress-project.json. Run npm run setup -- --project <slug> first.')

    slug = manifest['project']
    site, local, state_path = project_paths(root, slug)
    state = json.loads(state_path.read_text()) if state_path.is_file() else {}

    preview_url = manifest.get('preview_url') or state.get('url', 'http://127.0.0.1:8090')
    parsed_url = urlsplit(preview_url)
    port = parsed_url.port or state.get('port', 8090)
    preview_ok, status_code, _ = check_preview_http(preview_url)
    preview_live = f'running (HTTP {status_code})' if preview_ok and status_code and status_code < 500 else 'stopped'

    branch = manifest.get('branch', 'main')
    commit = 'uncommitted'
    dirty_count = 0
    if (site / '.git').is_dir():
        head_res = git(site, 'rev-parse', 'HEAD', check=False)
        if head_res.returncode == 0:
            commit = head_res.stdout.strip()
        branch_res = git(site, 'symbolic-ref', '--short', 'HEAD', check=False)
        if branch_res.returncode == 0:
            branch = branch_res.stdout.strip()
        status_res = git(site, 'status', '--porcelain', check=False)
        if status_res.returncode == 0:
            dirty_count = len([line for line in status_res.stdout.splitlines() if line.strip()])

    status = manifest.get('delivery_status') or {}
    code_st = status.get('code_pushed') or {}
    db_st = status.get('database_backed_up') or {}
    media_st = status.get('media_backed_up') or {}
    prev_st = status.get('preview_verified') or {}
    mig_st = status.get('hosting_migration') or {}

    docs_dir = local / 'docs'
    docs_dir.mkdir(mode=0o700, parents=True, exist_ok=True)
    handoff_path = docs_dir / 'SESSION-HANDOFF.md'
    legacy_root_handoff = root / 'SESSION-HANDOFF.md'
    existing_notes = extract_notes_section(handoff_path) or extract_notes_section(legacy_root_handoff)
    archived_path = archive_legacy_handoff(handoff_path if handoff_path.is_file() else legacy_root_handoff, local) if archive_old else None

    if not existing_notes or next_step or decisions or pending_reviews:
        notes_lines = []
        notes_lines.append(f'- **Next step**: {next_step or "Verify doctor checks and continue the next planned section."}')
        if decisions:
            for item in decisions:
                notes_lines.append(f'- **Decision**: {item}')
        if pending_reviews:
            for item in pending_reviews:
                notes_lines.append(f'- **Pending review**: {item}')
        if existing_notes and not (next_step and decisions and pending_reviews):
            # Keep previous custom lines that are not replaced
            for line in existing_notes.splitlines():
                stripped = line.strip()
                if not stripped:
                    continue
                if next_step and stripped.startswith('- **Next step**:'):
                    continue
                if stripped not in notes_lines:
                    notes_lines.append(stripped)
        notes_body = '\n'.join(notes_lines)
    else:
        notes_body = existing_notes

    plugins_str = ', '.join(f'`{p}`' for p in manifest.get('active_plugins', [])) or 'none'
    repo_str = f'`{manifest["repository"]}`' if manifest.get('repository') else 'local-only (no remote)'
    archive_note = f'\n- **Archived legacy handoff**: `{archived_path.relative_to(root)}`\n' if archived_path else ''

    content = f"""{GENERATED_MARKER}
# Session Handoff — {manifest.get('name', slug)}

Generated {now_iso()} from verified project state (`trekpress-project.json`).
Run `npm run doctor` before starting implementation to confirm everything below matches reality.

## Verified Project State

- **Project**: `{slug}`
- **Canonical folder**: `{manifest['canonical_folder']}`
- **GitHub repository**: {repo_str}
- **Branch**: `{branch}`
- **HEAD commit**: `{commit}` ({dirty_count} uncommitted file(s))
- **Preview URL**: {preview_url} (port `{port}`, currently {preview_live})
- **Database**: `{manifest['database']['engine']}` at `{manifest['database']['location']}`
- **Active theme**: `{manifest['active_theme']}`
- **Active plugins**: {plugins_str}
- **Delivery format**: `{manifest['delivery_format']}`
- **Review mode**: `{manifest['review_mode']}`{archive_note}

## Separate Code & Content Delivery Status

> A Git push delivers code only; database and uploaded media require separate private backup and hosting migration.

| Check | Status | Details |
| --- | --- | --- |
| Code pushed | `{code_st.get('status', 'no')}` | {code_st.get('commit') or 'not pushed'} on `{code_st.get('branch', branch)}` |
| Database backed up | `{db_st.get('status', 'no')}` | {db_st.get('path') or 'run `npm run project:backup`'} |
| Media backed up | `{media_st.get('status', 'no')}` | {media_st.get('path') or 'run `npm run project:backup`'} |
| Preview verified | `{prev_st.get('status', 'no')}` | {prev_st.get('url') or preview_url} |
| Hosting migration | `{mig_st.get('status', 'pending')}` | manual cPanel/Plesk deployment |

## Decisions & Pending Work

{notes_body}
"""
    handoff_path.write_text(content)
    return handoff_path


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--next-step', help='Set the exact next step in Decisions & Pending Work')
    parser.add_argument('--decision', action='append', help='Record a project decision')
    parser.add_argument('--pending-review', action='append', help='Record a pending client review item')
    parser.add_argument('--no-archive', action='store_true', help='Do not archive non-generated legacy SESSION-HANDOFF.md')
    args = parser.parse_args(argv)
    try:
        path = generate_handoff(
            ROOT,
            next_step=args.next_step,
            decisions=args.decision,
            pending_reviews=args.pending_review,
            archive_old=not args.no_archive,
        )
        print(f'Generated {path.relative_to(ROOT)} from verified state.')
        return 0
    except RuntimeError as error:
        print(str(error), file=sys.stderr)
        return 1


if __name__ == '__main__':
    sys.exit(main())
