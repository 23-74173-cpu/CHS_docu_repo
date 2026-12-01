"""Stage B: unarmed trusted-adapter interfaces only; no operational providers."""
import importlib.util
import sys
import unittest
from pathlib import Path

SOURCE = Path(__file__).resolve().parent.parent.parent / 'scripts/qa/h5_trust_contracts.py'
SPEC = importlib.util.spec_from_file_location('h5_trust', SOURCE)
TRUST = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(TRUST)


class StageBInterfaceTest(unittest.TestCase):
    """Verify that Stage B interfaces exist and are fail-closed by default."""

    def test_custodian_provider_interface_exists_and_refuses(self):
        provider = TRUST.CustodianProvider()
        with self.assertRaises(TRUST.Refused):
            provider.launch()
        with self.assertRaises(TRUST.Refused):
            provider.reserve()
        with self.assertRaises(TRUST.Refused):
            provider.dispatch()

    def test_authorization_provider_interface_exists_and_refuses(self):
        provider = TRUST.AuthorizationProvider()
        with self.assertRaises(TRUST.Refused):
            provider.key('any-key')
        with self.assertRaises(TRUST.Refused):
            provider.verify('any-key', b'sig', b'payload')

    def test_release_provider_interface_exists_and_refuses(self):
        provider = TRUST.ReleaseProvider()
        with self.assertRaises(TRUST.Refused):
            provider.measure('a' * 40)

    def test_observation_provider_interface_exists_and_refuses(self):
        provider = TRUST.ObservationProvider()
        with self.assertRaises(TRUST.Refused):
            provider.observe()

    def test_all_four_new_interfaces_are_base_classes(self):
        # Ensure they are classes, not instantiated objects
        for cls in (TRUST.CustodianProvider, TRUST.AuthorizationProvider,
                    TRUST.ReleaseProvider, TRUST.ObservationProvider):
            self.assertTrue(isinstance(cls, type))

    def test_trusted_adapter_constructs_with_no_members(self):
        adapter = TRUST.TrustedAdapter()
        self.assertIsNone(adapter.custodian)
        self.assertIsNone(adapter.authorization)
        self.assertIsNone(adapter.release)
        self.assertIsNone(adapter.observation)
        self.assertIsNone(adapter.source)
        self.assertIsNone(adapter.clock)
        self.assertIsNone(adapter.state)
        self.assertIsNone(adapter.anchor)
        self.assertIsNone(adapter.docker)
        self.assertIsNone(adapter.database)

    def test_trusted_adapter_refuses_unknown_dependency(self):
        with self.assertRaisesRegex(TRUST.Refused, 'unknown trusted-adapter dependency'):
            TRUST.TrustedAdapter(unknown_thing=object())

    def test_trusted_adapter_require_available_refuses_when_unconfigured(self):
        adapter = TRUST.TrustedAdapter()
        with self.assertRaisesRegex(TRUST.Refused, 'unavailable trusted-adapter dependency'):
            adapter.require_available()

    def test_trusted_adapter_launch_reserve_dispatch_refuse_when_unconfigured(self):
        adapter = TRUST.TrustedAdapter()
        with self.assertRaisesRegex(TRUST.Refused, 'unavailable trusted-adapter dependency'):
            adapter.launch()
        with self.assertRaisesRegex(TRUST.Refused, 'unavailable trusted-adapter dependency'):
            adapter.reserve()
        with self.assertRaisesRegex(TRUST.Refused, 'unavailable trusted-adapter dependency'):
            adapter.dispatch()

    def test_trusted_adapter_calls_underlying_refusal_when_bare_provider_supplied(self):
        # Supplying a bare base provider does not enable execution; it still refuses
        adapter = TRUST.TrustedAdapter(
            custodian=TRUST.CustodianProvider(),
            authorization=TRUST.AuthorizationProvider(),
            release=TRUST.ReleaseProvider(),
            observation=TRUST.ObservationProvider(),
            source=TRUST.SourceProvider(),
            clock=TRUST.ClockProvider(),
            state=TRUST.ProtectedStateProvider(),
            anchor=TRUST.AnchorProvider(),
            docker=TRUST.DockerObservationProvider(),
            database=TRUST.MariaDbObservationProvider(),
        )
        with self.assertRaisesRegex(TRUST.Refused, 'no trusted custodian'):
            adapter.launch()
        with self.assertRaisesRegex(TRUST.Refused, 'no trusted custodian'):
            adapter.reserve()
        with self.assertRaisesRegex(TRUST.Refused, 'no trusted custodian'):
            adapter.dispatch()

    def test_authorize_live_still_refuses_with_trusted_adapter(self):
        # Stage B authorization remains a separate owner gate; no live authorization
        adapter = TRUST.TrustedAdapter()
        with self.assertRaisesRegex(TRUST.Refused, 'Stage A cannot authorize'):
            TRUST.authorize_live(adapter)

        # Even with fully populated adapter (bare providers), authorize_live refuses
        full_adapter = TRUST.TrustedAdapter(
            custodian=TRUST.CustodianProvider(),
            authorization=TRUST.AuthorizationProvider(),
            release=TRUST.ReleaseProvider(),
            observation=TRUST.ObservationProvider(),
            source=TRUST.SourceProvider(),
            clock=TRUST.ClockProvider(),
            state=TRUST.ProtectedStateProvider(),
            anchor=TRUST.AnchorProvider(),
            docker=TRUST.DockerObservationProvider(),
            database=TRUST.MariaDbObservationProvider(),
        )
        with self.assertRaisesRegex(TRUST.Refused, 'Stage A cannot authorize'):
            TRUST.authorize_live(full_adapter)

    def test_synthetic_trust_not_promotable_to_trusted_adapter(self):
        # SyntheticTrust is for offline assessment only; not a live adapter
        from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey
        key = Ed25519PrivateKey.generate()
        trust = TRUST.SyntheticTrust(
            policy={'key_id': 'test', 'epoch': 1, 'clock': {'authority': 'synthetic', 'max_offset': 5, 'max_age': 60, 'skew': 2, 'max_ticket_age': 300}},
            keys={'test': key.public_key()},
            revoked=set(),
            source=TRUST.SourceProvider(),
            clock=TRUST.ClockProvider(),
            state=TRUST.ProtectedStateProvider(),
            anchor=TRUST.AnchorProvider(),
            docker=TRUST.DockerObservationProvider(),
            database=TRUST.MariaDbObservationProvider(),
        )
        # SyntheticTrust is not a TrustedAdapter
        self.assertNotIsInstance(trust, TRUST.TrustedAdapter)
        # authorize_live refuses SyntheticTrust
        with self.assertRaisesRegex(TRUST.Refused, 'Stage A cannot authorize'):
            TRUST.authorize_live(trust)


if __name__ == '__main__':
    unittest.main()