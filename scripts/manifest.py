#!/usr/bin/env python3
"""Read, write and update the canonical TrekPress project manifest (trekpress-project.json)."""
from datetime import datetime, timezone
import json
from pathlib import Path
import tempfile

MANIFEST_FILENAME = 'trekpress-project.json'
DELIVERY_FORMATS = ('wordpress-cpanel', 'source-packages')
REVIEW_MODES = ('section-by-section', 'uninterrupted')


def now_iso():
    return datetime.now(timezone.utc).replace(microsecond=0).isoformat()


def manifest_path(root):
    return Path(root) / MANIFEST_FILENAME


def default_delivery_status():
    return {
        'code_pushed': {
            'status': 'no',
            'commit': None,
            'branch': 'main',
            'remote': None,
            'updated_at': None,
        },
        'database_backed_up': {
            'status': 'no',
            'path': None,
            'engine': None,
            'verified': False,
            'updated_at': None,
        },
        'media_backed_up': {
            'status': 'no',
            'path': None,
            'file_count': 0,
            'updated_at': None,
        },
        'preview_verified': {
            'status': 'no',
            'url': None,
            'updated_at': None,
        },
        'hosting_migration': {
            'status': 'pending',
            'updated_at': None,
        },
    }


def database_location(root, slug, database):
    engine = database.get('engine', 'sqlite')
    if engine == 'mysql':
        host = database.get('host', 'localhost')
        name = database.get('name', '')
        return f'mysql://{host}/{name}'
    return f'.cache/projects/{slug}/database/site.sqlite'


def load_manifest(root):
    path = manifest_path(root)
    if not path.is_file():
        return None
    data = json.loads(path.read_text())
    if not isinstance(data, dict) or 'project' not in data:
        raise RuntimeError(f'Invalid project manifest at {path.name}.')
    return data


def save_manifest(root, data):
    path = manifest_path(root)
    data = dict(data)
    data['schema_version'] = 1
    data['updated_at'] = now_iso()
    if 'delivery_status' not in data or not isinstance(data['delivery_status'], dict):
        data['delivery_status'] = default_delivery_status()
    else:
        defaults = default_delivery_status()
        for key, value in defaults.items():
            if key not in data['delivery_status']:
                data['delivery_status'][key] = value
    if 'runtimes' not in data or not isinstance(data['runtimes'], dict):
        data['runtimes'] = {}
    with tempfile.NamedTemporaryFile(mode='w', dir=Path(root), delete=False, prefix='.trekpress-manifest-') as output:
        temporary = Path(output.name)
        try:
            json.dump(data, output, indent=2)
            output.write('\n')
            output.close()
            temporary.replace(path)
        finally:
            output.close()
            temporary.unlink(missing_ok=True)
    return path


def resolve_project_slug(root, requested_slug=None):
    """Return the requested slug or the canonical slug from trekpress-project.json."""
    if requested_slug:
        return requested_slug
    manifest = load_manifest(root)
    if manifest and manifest.get('project'):
        return manifest['project']
    raise RuntimeError('No --project specified and no trekpress-project.json manifest found. Run npm run setup -- --project <slug> first.')


def update_delivery_status(root, key, fields):
    manifest = load_manifest(root)
    if not manifest:
        return None
    status = manifest.setdefault('delivery_status', default_delivery_status())
    entry = dict(status.get(key) or {})
    entry.update(fields)
    entry['updated_at'] = now_iso()
    status[key] = entry
    save_manifest(root, manifest)
    return manifest


def build_manifest(root, slug, state, delivery_format='wordpress-cpanel', review_mode='section-by-section',
                   active_theme=None, active_plugins=None, existing=None):
    existing = existing or {}
    db = state.get('database', {'engine': 'sqlite'})
    theme_rel = active_theme or existing.get('active_theme') or f'projects/{slug}/wp-content/themes/trekking-platform-theme'
    plugins_rel = active_plugins or existing.get('active_plugins') or [f'projects/{slug}/wp-content/plugins/trekking-platform-core']
    return {
        'schema_version': 1,
        'project': slug,
        'name': state.get('name', slug),
        'canonical_folder': f'projects/{slug}',
        'repository': state.get('repository'),
        'branch': state.get('branch', 'main'),
        'preview_url': state.get('url', 'http://127.0.0.1:8090'),
        'database': {
            'engine': db.get('engine', 'sqlite'),
            'location': database_location(root, slug, db),
        },
        'active_theme': theme_rel,
        'active_plugins': plugins_rel,
        'delivery_format': delivery_format,
        'review_mode': review_mode,
        'delivery_status': existing.get('delivery_status', default_delivery_status()),
        'runtimes': existing.get('runtimes', {}),
    }
