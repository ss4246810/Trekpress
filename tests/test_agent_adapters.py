"""Guard agent entrypoint generation against overwriting user-owned files."""
import importlib.util
from pathlib import Path
import tempfile
import unittest

MODULE = Path(__file__).resolve().parents[1] / 'scripts/agent_adapters.py'
spec = importlib.util.spec_from_file_location('trekpress_agent_adapters', MODULE)
adapters = importlib.util.module_from_spec(spec)
spec.loader.exec_module(adapters)


class AgentAdapterTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        for source in adapters.SOURCES:
            path = self.root / source
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text('Shared project instructions', encoding='utf-8')

    def test_user_owned_file_blocks_all_writes(self):
        path = self.root / '.github/copilot-instructions.md'
        path.parent.mkdir(parents=True)
        path.write_text('Keep my existing instructions', encoding='utf-8')
        with self.assertRaises(RuntimeError):
            adapters.sync(self.root)
        self.assertEqual(path.read_text(), 'Keep my existing instructions')
        self.assertFalse((self.root / 'CLAUDE.md').exists())

    def test_sync_never_writes_through_a_symlink(self):
        outside = self.root / 'personal-instructions.md'
        outside.write_text('Personal instructions', encoding='utf-8')
        (self.root / 'CLAUDE.md').symlink_to(outside)
        with self.assertRaises(RuntimeError):
            adapters.sync(self.root)
        self.assertEqual(outside.read_text(), 'Personal instructions')

    def test_missing_source_blocks_generation(self):
        (self.root / adapters.SOURCES[1]).unlink()
        with self.assertRaises(RuntimeError):
            adapters.sync(self.root)
        self.assertFalse((self.root / 'CLAUDE.md').exists())

    def test_linked_config_directory_blocks_all_writes(self):
        shared = self.root / 'shared-agent-settings'
        shared.mkdir()
        (self.root / '.github').symlink_to(shared, target_is_directory=True)
        with self.assertRaises(RuntimeError):
            adapters.sync(self.root)
        self.assertEqual(list(shared.iterdir()), [])
        self.assertFalse((self.root / 'CLAUDE.md').exists())

    def test_local_override_is_reported_without_modification(self):
        adapters.sync(self.root)
        entry = self.root / 'GEMINI.md'
        modified = entry.read_text() + '\nLocal custom instruction.\n'
        entry.write_text(modified, encoding='utf-8')
        self.assertTrue(adapters.check(self.root))
        self.assertEqual(entry.read_text(), modified)


if __name__ == '__main__':
    unittest.main()
