# Codex 1.3.81 audit record

Independent audit (Phase A), remediation (B) and verification (C) by Codex, integrated 2026-12-14. Status: **local candidate, not released**. Production verification by the owner is still outstanding.

- Baseline: the Codex 1.3.80 snapshot is byte-identical to `main` at `dbfa260` (all 121 files of `manifests/baseline.sha256` match; checked 2026-12-14). Verified.
- Closure matrix: [CLOSURE-1.3.81.md](CLOSURE-1.3.81.md). Phase B and C report: [PHASE-BC-1.3.81.md](PHASE-BC-1.3.81.md). Stabilization notes: [STABILIZATION-1.3.81.md](STABILIZATION-1.3.81.md).
- Owner checks, staging and rollback: [docs/release-1.3.81-owner-checklist.md](../../docs/release-1.3.81-owner-checklist.md).
- Evidence: [EVIDENCE-README.md](EVIDENCE-README.md), `logs/` (text logs), `replay/` (disposable-environment scripts, macOS arm64; not replayed in the cloud container). Screenshots and the original archives are kept outside Git in the project files, folder `security-audit/codex-1.3.81/`.
- Release checksums as supplied: `RELEASE-SHA256SUMS` (they name files that live in the project files folder, not in this repo).
