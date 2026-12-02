# ReqShield production remediation and release-readiness plan

Status: upstream remediation and regression coverage implemented; final hosted acceptance and post-publication consumer qualification open, 2026-12-02. Base main `733b54e98d76b43b9b651dae0b859e5bf8152bb8`; published release 3.3.1. Release version is deliberately undecided. Scope: ReqShield only; upstream dependency defects and Foundation/testbed fixture work must be recorded separately, not silently worked around. No merge/tag/publish in this PR without separate authorization.

## Inputs and evidence

- [Production handoff REQ-001–004](https://github.com/infocyph/infbyte-app-experiment/blob/main/feedbacks/reqshield.md)
- [PHPForge engineering principles](https://github.com/infocyph/PHPForge/blob/main/resources/engineering-principles.md)
- [Security & Standards baseline](https://github.com/infocyph/ReqShield/actions/runs/46234127000): 9 failed, 6 passed, 1 expected release skip; all six QA matrix jobs and all three analysis jobs failed. Benchmarks, clean install, matrix preparation and security report passed. Same main SHA passed on Nov 1 (run 41283533968), so dependency/tool drift is a candidate, not an excuse.
- Representative QA [8.5 stable](https://github.com/infocyph/ReqShield/actions/runs/46234127000/job/141256274844) and [8.4 lowest](https://github.com/infocyph/ReqShield/actions/runs/46234127000/job/141256274812): Rector StringClassNameToClassConstantRector reports ValidationFailedException.php; Pint/PHPCS passed; verify exact proposed change and source revision before editing (inspected file contains no obvious string class reference).
- [8.5 analysis](https://github.com/infocyph/ReqShield/actions/runs/46234127000/job/141256274792): PHPStan 225, Psalm 994 diagnostics (not unique defects); Psalm categories include source MissingOverrideAttribute 322, ClassMustBeFinal 113, UnusedClass 113, MissingThrowsDocblock 103; test overrides, internal access, types and fixture errors. PHPStan exit 1, Psalm exit 2. 8.6 Psalm also reports 994. Avoid blindly making public extension types final or deleting public rule classes. Identify detector false positives, preserve contracts, prefer source corrections; no suppression/baseline/scan exclusions to pass.
- [Dependabot PR #22](https://github.com/infocyph/ReqShield/pull/22) broadens Runwire ^3.0 to ^3.0 || ^4.0. Existing require-dev DBLayer ^6.1.3 and Runwire ^3.0, PHP >=8.4. Verify actual published dependency APIs and floors, not simply constraints. Coordinate overlap without merging #22.
- Tree inventory: 307 tracked files: 193 source, 41 tests, 11 benchmarks, 5 probes, 24 docs, 23 .github and 10 root files. Initial targeted inspection of orchestration, casting, sanitizing, wildcard, parser, sizing, result, DB/Runwire boundaries and workflow configurations; full file-by-file source/test audit still pending B01–B08. No hosted execution or production defect reproduction yet.

## Production findings ledger

All are candidates until reproduction and documented contract comparison; exact installed ReqShield version and fixture revision still require package inventory. Original [consumer run](https://github.com/infocyph/infbyte-app-experiment/actions/runs/45661843498) reports:

| ID | Observed failure | Source hypothesis and required evidence |
| --- | --- | --- |
| REQ-001 P1 | Jobs 139376650621 wildcard cast failed; 139376720146 wildcard normalization/cast or unknown isolation failed; 139376719809 direct/wildcard cast order or stripping mismatch | Validator::prepareValidationDataAndSchema, HasValidatorExecution::validateInternal, HasValidatorInternals::prepareNestedData, HasValidatorSchemaCasting::applyCasts and ValidationResult::typed. Casts operate on flat validated keys, direct then wildcard; determine documented flat output versus consumer nested expectation, ancestor/leaf consistency and whether parent projection can retain uncast/unknown data. Test independent expected arrays, concrete paths and typed values on direct and compiled execution. Do not change public result shape casually. |
| REQ-002 P2 | Jobs 139376717610 sanitizer composition failed; 139376719844 positive sizes rejected; 139376721267 InputLimitException max wildcard expansions 4 in WildcardPath.php:85 | SanitizerMapApplier applies direct then flattened wildcard and unflattens; inspect shape/empty array preservation, literal dotted keys and ancestor transformations. BaseRule::getSize checks array size metadata and numeric before string length; distinguish numeric strings, real upload structures vs ordinary arrays, UTF-8 characters vs bytes. NestedValidator::expandWildcards shares expanded map with direct rules; WildcardPath::appendExpanded counts the entire map before assignment; verify documented limit semantics and overlapping paths before changing accounting. Registry/profile isolation and bound exhaustion need direct/compiled tests. |
| REQ-003 P2 | Job 139376722328 positive patterns rejected; 139376886688 and 139376887427 valid expression rejected direct/compiled | Bengali letters-only expression fixture excludes combining marks; keep as fixture correction, not automatic library defect. RuleExpressionParser::splitRules/detectRegexDelimiter/updateRegexState, AbstractRegexPatternRule, Alpha/AlphaDash/AlphaNum: test paired delimiters, nested delimiters, alternation, escaped characters/classes, Unicode marks/properties and invalid PCRE patterns; maintain fail-closed, bounded work. |
| REQ-004 P1 | Security regression coverage requirement, not confirmed failure | HasValidatorExecution, ValidationPlan, SchemaCompiler, NestedValidator, FieldAlias, BatchExecutor, DBLayerDatabaseProvider, RunwireExecution; hostile nested inputs and limits, cancellation, tenant isolation, projection, unknown policy, schema composition, locale, JSON Schema/OpenAPI, native DB truth, Foundation contract; validation before DB/side effects, no hidden I/O or leaked request state. |

## Implementation and tracker

One logical batch = one commit; target 50–100 related analyzer diagnostics (not arbitrary edits) per analyzer batch, split if needed; never combine incompatible semantic changes. Each commit updates this tracker with evidence, exact SHA/run/job, affected public contracts, diagnostic delta and remaining work. Hosted GitHub Actions only. No auto merge, vendor patches, weakened assertions, skip/baseline workarounds, pinned dependency revisions or broad speculative rewrites. Keep composer.lock ignored.

| Batch | Scope and required deliverables | Status |
| --- | --- | --- |
| B00 | Baseline inventory, feedback and representative CI logs, preliminary source mapping, open PR | Initial audit recorded; PR #23 opened |
| B01 | Reproduce consumer REQ-001–003 on exact installed package; compare fixture/contract and identify confirmed defects; inspect all remaining source/tests/docs/probes; track file coverage | Historical artifacts recovered and classified; upstream regressions implemented; original consumer rerun blocked until publication |
| B02 | QA/tooling: exact Rector correction, PHPForge standard gates, PHP 8.4/8.5/8.6 matrix coverage, missing concurrency cancellation, action versions and release guard; verify dev dependency floors and latest compatible published DBLayer/Runwire, runtime optionality | Verified on f3b86b4; refreshed on 62d21d0 |
| B03 | Static analysis source queue, real type/boundary/throws/override corrections in logical batches; distinguish extension/public contracts from internal final/unused candidates; audit ext requirements; PHPStan/Psalm counts per PHP | Zero verified on 62d21d0 (all three PHP versions); final check pending |
| B04 | Static analysis test/fixture/benchmark/probe queue, legitimate namespaces/overrides and checked resource creation, no reduced scan scope | Verified on f3b86b4 |
| B05 | REQ-001 wildcard/cast/projection contract: direct/compiled parity, overlapping parent/leaf, unknown stripping, sparse/associative keys, invalid cast errors, exact output shape and ordering | Verified on f3b86b4 (B05a/b/c) |
| B06 | REQ-002/003 sanitizers, size, registry, Unicode/parser: verify ordering and zero/false/null, arrays/uploads, native PHP regex semantics and limits, rule metadata, direct/compiled parity | B06a–f implemented; 435 tests passed on c94a521; final analyzer check pending |
| B07 | REQ-004 security and DB/Runwire integration: hostile input, bounded expansion/flattening, isolation, native candidate comparisons in SQLite/MySQL/PostgreSQL, cancellation, lifecycle and optional integration | B07a–e implemented; guard/QA/parity passed on 62d21d0; final soak pending |
| B08 | Full PHPForge 13-family structural and hot-path review: remove only genuinely redundant internal types/files/call hops with caller evidence; preserve public contracts; measure allocation, regex/flatten/plan caches, repeated rule passes and DB batching | B08a–d implemented; 193/193 runtime files structurally reviewed; final RPM pending |
| B09 | Docs, README, upgrade/compatibility notes, examples, API/JSON Schema/OpenAPI exports and distribution; consumer feedback evidence/fixture handoff | B09a/b implemented; consumer feedback updated at d8cd0ca; final verification pending |
| B10 | Hosted full QA/analyzer/benchmarks/docs/DB parity/persistent soak/host RPM/release acceptance; published-package consumer qualification (PHP 8.5 and supported upstream versions); choose version from proven compatibility impact; final tracker audit | Final hosted acceptance pending; publish/retest and version authorization outstanding |

## Engineering rule applicability and verification

Each row starts pending; update per batch with affected symbols, exact ruling, evidence, and status verified/failed/blocked/pending. These are not blanket claims of compliance.

| Rule IDs / ruling | Affected boundary | Required evidence |
| --- | --- | --- |
| EXEC-01–03; CORE-01/02: scope, correctness and public contracts first | All batches, validation semantics and extension points | Contract/affected callers, explicit decisions, final diff and verification revision |
| FLOW-02/04/10: source-level detector fixes, PHPForge gates, verification | CI, src/test/probe/bench | Full unweakened matrix, analyzer artifact diagnostics, failure exits |
| PERF-01–07: representative sustained successful throughput, regression budget | Mutable/compiled, nested, DB, host RPM and soak | Existing comparable host/probe workloads; define budgets per current PHPForge policy before measurement, report variance/correctness/peak memory; no claim from microbench only |
| COMPAT-01–05: PHP 8.4+ and documented contracts | Public rules, constructors, schemas, optional PSR and integration | Floor/latest install, direct/compiled parity, migration impact, docs tests |
| TYPE-01/02: explicit trust boundaries and failures | Casts, parser, uploads, provider outputs | Negative tests, exact errors, real types, false/null handling |
| STRUCT-01–17: cohesion, call hops and extension boundaries | 193 src files incl. many small rule subclasses, traits and services | Inventory, public caller/BC evidence, benchmark justified changes; size review triggers not automatic defects |
| REQUEST-01–05: request path and serialization | Input normalization, projection, schema export | Explicit bounded transformations, no repeated unnecessary work, hostile input regression |
| MEM-01–09: allocation and bounded iteration | Flatten/expand/cast and process caches | Worst-case limits, memory/worker trend, measured alternatives |
| SEC-01–10: safety and security primitives where applicable | Regex, key delimiters, uploads, hash utility, URL/DNS and validation | Trust boundary tests, fail-closed behavior; OTP/password-generation/crypto benchmarking not applicable unless that path changes (ReqShield does not own issuance); verify actual hash use |
| DATA-01–07: DB and cache correctness | DBLayer bridge, batch executor, process/schema caches | Native engines, typed truth, tenant/context isolation, bounded cache and retry ownership |
| OBS-01–04: extension and diagnostics | callbacks, failures, error metadata | No sensitive input logging, exact error metadata and cancellation |
| CONFIG-01–06: dependency/config/autoload | composer, metadata, workflow matrices | Composer floor/stable, optional deps and package contents |
| OPS-01–12: lifecycle, releases, production parity | Runwire execution, hosted workers and PHP-FPM | soak, cancellation, hosted release guard, consistent artifacts; administrative migrations not owned by this library unless introduced |

## Acceptance

All REQ findings classified with exact source/version and regression or fixture handoff; full unweakened required CI green on final SHA; no remaining unexplained analyzer errors, no unreviewed blocking rule, compatible release target selected only after evidence. Testbed's frozen 2,177 routine tuples and two native gRPC modes remain unchanged except separately justified regression additions. Upstream consumer qualification against published package is a post-publication dependency, not a claim this PR is already released. Do not mark B10 complete based on earlier SHA or on scheduled-only CI. No automatic merge.

### B02a — first hosted PR evidence and CI corrections (2026-12-02)

Baseline PR head `b7e56f3`: DB parity, persistent soak and PHP-FPM RPM passed; Security & Standards, Documentation and Release Acceptance Guard failed. [QA job](https://github.com/infocyph/ReqShield/actions/runs/46784204125/job/143129916485) explicitly identifies `BaseRule::isUploadedFileObject` string-to-class-constant Rector correction, preserving optional PSR interface lookup. [Docs job](https://github.com/infocyph/ReqShield/actions/runs/46784203311/job/143129846092) reports orphan plan; add to Development toctree instead of suppressing warnings. [Release guard](https://github.com/infocyph/ReqShield/actions/runs/46784203130/job/143129844725) fails PHPStan (225); [8.5 analysis](https://github.com/infocyph/ReqShield/actions/runs/46784204125/job/143129916449) reports 225 PHPStan / 1056 Psalm. Add cancellation to all six workflows, protect tag runs from cancellation, extend native DB parity to PHP 8.6 while preserving PHP 8.4/8.5 and historical FPM comparison. Published dependency inventory: Runwire 4.0.1, DBLayer 6.1.4; compatibility review before changing constraints. No detector or test weakening. FLOW-02, COMPAT-01, OPS-07/11: pending hosted verification. B01 and dependency compatibility remain open.

### B03a — source overrides (2026-12-02)

Added 30 explicit `#[\\Override]` attributes across 10 direct BaseRule subclasses; confirmed all three method declarations and Rule interface contracts. Baseline Psalm job 143129916449. No public finality or behavior changes. FLOW-02, COMPAT-01/02, TYPE-01: hosted verification pending. Batch smaller than target to respect connector call limits.

### B03b — source overrides (2026-12-02)

Added 24 explicit `#[\\Override]` attributes across 8 additional direct BaseRule subclasses, verified against Rule interface. No public finality or behavior changes. FLOW-02, COMPAT-01/02, TYPE-01: hosted verification pending.

### B03c — 84 rule overrides in one commit

Hosted baseline `33d526c`, [Security & Standards run 46785603722](https://github.com/infocyph/ReqShield/actions/runs/46785603722): all six QA jobs and three benchmark jobs passed; PHP 8.5 analysis job 143134783088 reported Psalm 1001 (previous 1056), PHPStan 225. Documentation and DB parity also passed. B03c corrects 84 MissingOverrideAttribute findings across 28 rule classes; Rule interface and BaseRule/abstract parent chain verified. No signature, public finality or algorithm changes; FLOW-02 / COMPAT-01/02 / TYPE-01. One batch, one commit; target 50–100 related findings. New CI pending.

### B03d — 57 inherited rule overrides in one commit

Corrected 57 MissingOverrideAttribute findings across 24 concrete rule classes from job 143134783088, including protected specialization hooks, verifying each declaration against its actual parent chain and Rule contract. No changes to rule decisions, signatures, ordering or public finality. FLOW-02 / COMPAT-01/02 / TYPE-01: pending final-head CI; B03c and B03d together submit 141 override corrections in two commits. No detector changes.

### B03e — 63 inherited rule overrides (2026-12-02)

Verified head `3fed594`: [Security & Standards run 46786342490](https://github.com/infocyph/ReqShield/actions/runs/46786342490), all six QA and three benchmark jobs passed; [PHP 8.5 analyzer job 143137362806](https://github.com/infocyph/ReqShield/actions/runs/46786342490/job/143137362806) reported Psalm 860 and PHPStan 225, down 141 Psalm findings from 1001. Documentation, DB parity, FPM and persistent worker soak passed; release guard remains red. B03e adds 63 explicit Override attributes across 37 rule classes, with inherited declaration checks for each method, including abstract specialization hooks. No public finality, signature or algorithm changes. All staged tree edits consolidated into one commit; no intermediate branch updates. FLOW-02 / COMPAT-01/02 / TYPE-01: new-head hosted verification pending. Target 50–100 related feedback findings per batch, exactly one commit per batch, unless fewer remain in a coherent category. Production defects require independent reproductions, not inflated counts.

### B03f — 64 remaining source overrides (2026-12-02)

Addressed 64 MissingOverrideAttribute diagnostics from baseline job 143137362806 across 23 source classes: remaining rule implementations and specialization hooks, DatabaseProvider implementation, and MessageBag's native PHP interface methods. Verified declarations against actual parent chains and Rule/DatabaseBatchRule/DatabaseProvider contracts or native ArrayAccess, Iterator, Countable, JsonSerializable and Stringable methods. No behavior, finality or signature changes. One batch = one commit; all intermediate tree edits consolidated before ref update. Together B03e/f submit 127 source override corrections. FLOW-02 / COMPAT-01/02 / TYPE-01: hosted verification pending. Remaining test overrides and other analyzer categories are separate work.

### B04a — test contract and fixture boundary fixes (2026-12-02)

Head `7e5f55b`, [8.5 analysis](https://github.com/infocyph/ReqShield/actions/runs/46787567793/job/143141681758): Psalm 733, PHPStan 225; all six QA and three benchmark jobs passed; documentation and DB parity passed, release guard red. Corrected 44 remaining test MissingOverrideAttribute diagnostics across 12 files, matching actual Rule/DatabaseProvider implementations; guard five tempnam failures before fixture writes and constructor calls (10 PossiblyFalseArgument diagnostics). 54 targeted diagnostics, one commit. Existing assertions preserved, explicit fixture setup failure; no production behavior or detector changes. FLOW-02, TYPE-01, COMPAT-01/02: hosted verification pending.

### B04b — align fixture consumer namespaces (2026-12-02)

Target 52 fixture-internal diagnostics (InternalClass/InternalProperty/InternalMethod) across eight schema and validation tests from analyzer job 143141681758. Tests now reside in their existing ReqShield Tests directory namespaces, matching their first-party fixture ownership; qualify PHP built-in classes and preserve the namespaced cleanup helper guard. Assertions and production contracts unchanged. Excluded 19 Runwire internal API diagnostics deliberately: external dependency boundary must be investigated rather than concealed by namespace. FLOW-02 / COMPAT-02 / STRUCT-14: actual CI verification pending. One batch = one commit.

### B04c — namespace regression correction

Hosted run 46788244511 on `3073f50` reports Psalm 628 (down 105) and PHPStan 226 (up one), QA red because NewFeatureScopeTest's native stdClass was not qualified after namespacing. Qualify the native class; preserve the exception assertion. Reference integrity and Pest must be reverified. No gate changes. This is a one-defect corrective commit, not an artificially padded analyzer batch.

### B03g — explicit source exception contracts

Documented 75 direct throw-site diagnostics across 56 methods in 10 source files, from PHP 8.5 analysis job 143143922031. Each diagnostic line checked for an actual throw and enclosing method; existing parameter/return PHPDoc preserved. No exception behavior altered. Newly visible transitive contracts require later verification; FLOW-02, COMPAT-04, TYPE-02 pending CI.

### B03h — explicit built-in rule references

The baseline reports false dead-code findings for dynamically assembled builtin rule class names. Replace namespace concatenation with an explicit constant class map keyed by enum values; all 108 entries checked against tracked source, same public token and class name, no new class loads at lookup. Existing resolver test now verifies exact original class names in addition to existence and Rule conformance. Expected removal of many UnusedClass diagnostics, actual count pending; finality is separate and no public class made final. CORE-01 / FLOW-02 / CONFIG-01 / PERF-06: verify full QA, analysis and performance.

### B03i — remaining source exception contracts

Documented 54 baseline throw-site and native dependency propagation diagnostics across 24 methods in 12 source files, from PHP 8.5 analysis job 143143922031. Checked reported operations and enclosing declarations; DBLayer/Runwire dependency exceptions remain visible and native cancellation semantics unchanged. Existing PHPDoc types preserved. Newly visible transitive contracts require fresh CI. FLOW-02 / COMPAT-04 / TYPE-02 / DATA-01: pending verification.

### B04d — typed assertions for advanced validation

Hosted analysis 143147376209 on `f3594d2`: PHPStan 225 / Psalm 495; all six QA jobs passed. Explicit builtin registry reduced UnusedClass from 124 to 12. Addressed 54 PHPStan diagnostics in ValidatorAdvancedBehaviorTest (mixed failure entry, provider payload shapes, DTO runtime assertions and nested schema access). The independent path assertion checks every intermediate array/key and preserves exact expected values; DTO type assertions remain executable. No relaxed contracts or detector changes. FLOW-02 / TYPE-01 / COMPAT-04: hosted verification pending.

### B03j — explicit public built-in rule contracts

Marked the first 56 registered non-final built-in rule classes as public API. These are existing consumer-instantiable rule objects, not newly exported types; preserving subclass compatibility avoids a breaking release solely to satisfy ClassMustBeFinal. Verified against the enum registry and the 8.5 analysis 143147376209. Documented object use and preferred extension contracts. Psalm's documented @api semantics identify genuine public surface, not a blanket detector exemption (https://psalm.dev/docs/running_psalm/issues/ClassMustBeFinal/). Internal helpers are excluded from this decision. FLOW-02 / CORE-01 / COMPAT-02 / STRUCT-14: verification pending. One batch, one commit.

### B03k — remaining public rule and primary API contracts

Marked 49 remaining registered built-ins plus Validator and Sanitizer as existing public API (51 targeted ClassMustBeFinal diagnostics). These entry points are documented and available to consumers; existing inheritance remains compatible. No internal class finality decisions or detector changes. Combined B03j/k cover all 105 reported non-final builtin rule classes and two primary APIs. FLOW-02 / COMPAT-02 / STRUCT-14: verify on new head; one batch = one commit.

### B04e — schema, compiled and profile test contracts

Targeted 55 PHPStan diagnostics in five test suites (17 registry, 15 rule snapshots, 9 compiled, 9 schema export, 5 profile) by executable type assertions and a precise stdClass fixture contract. Reuse existing mutable audit rule with matching field data; all isolation and export assertions retained. No source behavior or detector changes. FLOW-02 / TYPE-01: CI pending.

### B04f — validation, stress and dependency assertions

Release guard on `b916dd9` (job 143149555077) passed 387 tests / 4217 assertions, PHPStan 177 (down 48). Targeted 54 remaining PHPStan diagnostics across advanced payload options, callback/schema statistics, new feature scope, cache stress and native dependency manifest tests. Required optional keys are explicitly asserted (including nullable values), test callbacks normalize only known input types, cache caps and reflection data are runtime checked. No production changes, no removed test expectations. FLOW-02 / TYPE-01 / COMPAT-04 pending hosted verification.

### B04g — database, security, optimization and architecture fixtures

Release guard on `d414dda` (job 143150206039) passed 387 tests / 4344 assertions; PHPStan 123 (down 54). Targeted 60 prior PHPStan diagnostics: native provider test payloads now carry required field keys and list shape; runtime malformed-return test uses the mock boundary without relaxing DatabaseProvider contract; stream fixture documents resource and checks operations; schema, optimization and architecture tests assert actual types and keep security expectations. First-party mock consumes its declared trusted provider inputs. Nested state fixture returns an explicit boolean. FLOW-02 / TYPE-01 / DATA-01 / SEC-01 pending hosted verification.

### B04h — residual PHPStan and QA cleanup

- Baseline at `1013882`: PHPStan 27; Psalm 377 (PHP 8.5 analysis job 143151857446). QA reported one unused mock callback parameter (job 143151857596).
- Preserve malformed correlation-ID coverage with explicit mock argument assertions; remove 13 redundant list conversions; type benchmark parameters, verify actual typed benchmark output, assert valid PNG signatures and finite measured duration, and type the Pest placeholder.
- All changes preserve runtime contracts. Hosted verification pending on this commit; no quality-gate exemptions.

### B03l — propagated source exception contracts

Verified baseline `febc2ba`: PHPStan zero; Psalm 367; all six QA matrix and three benchmark jobs green, documentation, database parity, PHP-FPM regression and Runwire soak passed. Documented 70 propagated throw-site diagnostics across 45 methods using actual call sites and declared callee exceptions. No behavioral or gate changes. FLOW-02 / COMPAT-04 / TYPE-02 pending final-head verification.

### B03m — remaining source and benchmark propagation

Documented 83 exception findings across 37 methods, checked actual propagation sites against analysis job 143153968701. Existing exception behavior and performance subjects preserved. Remaining test-level exceptions and later transitive findings require fresh CI. COMPAT-04 / FLOW-02 / TYPE-02 pending verification.

### B03n — native extension, rule and validation type boundaries

Declared ext-filter as required (unconditional calls), iconv/intl optional; documented installation requirements. Corrected optional profile map narrowing, image result shapes, explicit dimensions truthiness, regex empty-pattern guards, UUID range bounds, enum class verification, wildcard capture fallback and reference returns; replaced deprecated ReflectionMethod form and redundant iteration values. Target approximately 50 diagnostics across source and manifest. No detector changes; existing public signatures retained. Hosted verification pending.

### B03o — next propagation wave and callable regression

Verified B03n baseline on job 143159943561: Psalm 282 (down 49), PHPStan 2 (callable cache key narrowing regression). Restore explicit string guard to preserve PHPStan correctness and fail-closed behavior. Documented 82 propagated source throw-site findings across 44 declarations after checking callee sites. No gate changes; future transitive diagnostics require fresh CI. FLOW-02 / COMPAT-04 / TYPE-02 pending verification.

### B04i — benchmark discovery and propagated exceptions

Targeted 35 benchmark throw-site diagnostics and 11 externally discovered PhpBench classes (46), plus resolver closure nullability and protected-access diagnostics (48). Annotate actual framework-discovered entry points; no analyzer suppression. Use reflection only during resolver benchmark setup rather than an inaccessible bound call; measured closure still exercises the cached resolver, with result type validation. This changes benchmark harness overhead; compare only equivalent subjects/configurations and do not infer production regression from this change. FLOW-02 / PERF-06 pending CI.

### B03p — transitive public and internal source exceptions

Verified analysis 143163359431: PHPStan zero again; Psalm 382, increased by newly exposed transitive exception contracts (235) despite removal of benchmark dead-code diagnostics. Addressed 97 source diagnostics across 38 declarations on this exact baseline. Existing behavior unchanged. QA style issue in ResolverBench recorded for next benchmark correction. FLOW-02 / COMPAT-04 / TYPE-02 pending verification.

### B04j — benchmark propagation and resolver QA

Addressed 68 exception diagnostics across 31 methods on analyzer job 143163359431, excluding ValidatorBench for its own batch. Corrected ResolverBench import order (Pint failure job 143163359415), removed unused compiler property; bound method closure retains compiler for benchmark lifetime. No runtime library behavior or quality gate changes. FLOW-02 / PERF-06 pending hosted verification.

### B04k — validator benchmark propagation

Addressed 63 exception diagnostics across 12 ValidatorBench methods, from analyzer job 143163359431. Preserved all benchmark workload and measurement behavior. FLOW-02 / PERF-06 pending hosted verification.

### B04l — Runwire public factories, leak checks and fixture types

Targeted 50+ test/probe diagnostics from analyzer job 143163359431: replace internal standalone request factory with public RequestContext::create on both supported Runwire 3.0.1/3.1. Replace internal DBLayer binding calls with intentional white-box checks on all four carrier/runtime/request/scope fields (verified on DBLayer 6.1.3/6.1.4); this detects partial state leakage as well. No production introspection introduced. Type cancellation callbacks and mutation closures; preserve Fiber suspension/resume, security PNG signatures, exception assertions and native database cases. White-box property checks are dependent on DBLayer private layout; verify new dependency versions and hosted soak. FLOW-02 / TYPE-01 / DATA-01 / OPS-07 pending CI.

### B03q — source propagation wave four

Hosted analysis job 143164896426 at `07f2c2b` verified PHPStan zero, Psalm 251 (down 131); six QA and three benchmark jobs passed. Added 61 exception-site contracts across 20 source methods after checking the exact unchanged source lines. B04l test/probe changes not yet reflected in these counts. FLOW-02 / TYPE-02 / COMPAT-04 pending hosted verification.

### B04m — cross-analyzer fixture compatibility

Release guard on `8ff0df1` (job 143165534983) passed 387 tests / 4536 assertions but PHPStan exposed six regressions: four list-inference differences and two literal base64 guard disagreements. Build actual list fixtures with append loops instead of array_map, and preserve the identical PNG payload using a typed hex pack. No quality gate changes. Corrective commit below target because only six new findings; hosted verification pending.

### B03r — validation context, regex metadata and compatibility boundaries

Release guard on `3bb85fc` (job 143166721801) passed 387 tests / 4534 assertions; PHPStan zero, Psalm 182; six QA and three benchmark jobs passed. Reconcile context optional execution and per-field batch flags, document nonempty generated regexes, accurately account for numeric PHP array keys in MessageBag, remove redundant conversions, document consistent constructor already enforced by PHPStan, and preserve public/extension class finality. Four protected cache constants are intentionally not changed yet: adding a native type changes subclass override requirements. FLOW-02 / TYPE-01 / COMPAT-02 / STRUCT-14 pending CI; actual diagnostic delta to be recorded.

### B04n — final benchmark propagation on 3bb85fc baseline

Documented 90 benchmark throw-site diagnostics across 23 methods from analyzer job 143166978151, matching actual operations. Full baseline PHPStan passed, QA/benchmarks/DB parity/soak/FPM/docs passed, Psalm 182. No benchmark workload changes. FLOW-02 / PERF-06 pending hosted verification.

### B03s — optional platform, probe and fixture boundaries

Resolve iconv/ICU truthiness without dropping cross-platform libiconv handling, preserve legacy exception and public MIME utility extensibility, document the existing BaseRule context hook rather than deleting consumer override behavior, assert optional fixture keys through the existing checked path helper, document fixture exceptions, use explicit environment defaults (preserving literal zero), and keep the FPM probe at its repository-relative location in both baseline/candidate deployments. No quality-gate changes. This is a residual mixed queue smaller than 50; actual diagnostics to be confirmed. FLOW-02 / COMPAT-02 / OPS-07 pending CI.

### B03t — filter result type reconciliation

Release guard 143169655408 on `104e179` passed 387 tests / 4534 assertions; PHPStan reported two return-type regressions because its filter_var signature admits false where Psalm inferred only string. Explicitly normalize the native string|false result at a shared private boundary, preserving prior false-to-empty semantics without suppressions. Two-finding corrective commit; pending hosted verification.

### B04o — repair fixture signature

Release guard job 143170816777 failed syntax validation on the accidentally truncated opening parenthesis in AuditDatabaseProvider::response. Restored the original signature; retain its new exception docblock. This is a single-defect corrective commit, not an artificially padded batch. Hosted verification pending.

### B03u — residual source propagation and subclass contracts

Documented 15 remaining source exception sites across 5 methods on analyzer job 143169742547. Reconcile numeric alias/error key types and avoid reindexing numeric aliases; add actual regression tests for public MessageBag/FieldAlias and built-in context hook override. Native int types on four existing protected cache constants intentionally require matching types on consumer subclass overrides. This is a compatibility change that must be included in release version selection and migration notes, not silently shipped; no merge or release authorized. FLOW-02 / TYPE-01 / COMPAT-02 pending hosted verification. Callable narrowing attempted with string branch before final invokable; verify both analyzers.

### B03v — residual Pint ordering

Release guard job 143171705070 passed 387 tests / 4540 assertions but reported two ordered_class_elements issues. Move new private helpers to their alphabetic/visibility position; no behavior change. Corrective commit, hosted verification pending.

### B04p — correct regression-test attribute syntax

Release guard job 143172235609 failed syntax validation at CoreRulesTest.php:1378 due to an accidentally doubled namespace separator. Restore the native Override attribute; the two new regression tests are retained. Hosted verification pending.

### B03w — final analyzer/style residuals

At `01447f1`, release guard job 143172916863 passed 389 tests / 4547 assertions; only Pint separation failed in the residual style queue. Analyzer job 143172994346 reported PHPStan 3 and Psalm 5. Restore explicit invokable-object narrowing, format the remaining callable string key, document the three propagated runtime exceptions and two fixture throw sites, and remove the orphaned section divider. No analyzer suppressions or gate changes. Eight diagnostics plus one style issue form a smaller final corrective batch; hosted verification pending.

### B03x — exhaustive callable identity narrowing

Verified head `dfa7348`: [8.5 analysis job 143174500569](https://github.com/infocyph/ReqShield/actions/runs/46797288099/job/143174500569) reports one PHPStan argument.type diagnostic, no failing Psalm result; identical PHPStan failure on 8.4 and 8.6. Release guard passed 389 tests / 4547 assertions before analysis failed. All six QA and three benchmark jobs, native DB parity, FPM, soak and docs passed. Native callable accepts only strings, arrays, closures and invokable objects; the latter three already return. Describe the proven remaining callable-string type rather than use a redundant check or implicit formatting. Cache key bytes, signature, and behavior unchanged. FLOW-02 / TYPE-01 / COMPAT-02: hosted verification pending. Single-finding corrective batch.

### B06a — exact-size magnitude regression

Consumer job [139376719844](https://github.com/infocyph/infbyte-app-experiment/actions/runs/45661843498/job/139376719844), fixture `c5c5efa:qa/workloads/ecosystem-granular-contracts.php`, expects size:2 for size metadata 2048 bytes. BaseRule::getSize returns 2.0, whereas Size used strict identity against integer 2. Compare numeric magnitude explicitly after a numeric guard (not general loose equality on untrusted input); preserve existing size interpretation and signatures. Independent direct/compiled regression covers 2, 2.0, numeric strings, Unicode, arrays, legacy size metadata, and unequal fractional measurements. TYPE-01 / COMPAT-02 / FLOW-02: hosted verification pending. Ordinary array/upload classification remains a separate review. No detector changes.

B01 additional source evidence: consumer registry job 139376721267 catches ValidationException but documented InputLimitException was correctly thrown; fixture mismatch, not a resource-limit bypass. Both Unicode expression jobs 139376886688 and 139376887427 use the letters-only Bengali fixture in ecosystem-utility-closure-boundaries.php; the positive string contains Unicode combining marks, so rejection is correct. Record separate consumer handoff; do not weaken regex semantics. Three cast/sanitizer fixtures explicitly expect nested projections without declaring parent rules; existing NestedValidationTest asserts dotted output. Preserve flat contract and qualify ancestor consistency separately.

### B02b — current dependency floors

The prior candidate `5907038` completed all six hosted workflows successfully: Security & Standards [46803483592](https://github.com/infocyph/ReqShield/actions/runs/46803483592), release acceptance 46803483088, docs 46803482992, DB parity 46803483076, persistent soak 46803484078 and FPM 46803482990. This verifies B03x and B06a on that revision, not later changes. Update the optional development chain to DBLayer ^6.2 (tag 6.2 resolves to f722867d9a680ab72fe4fc3ccd4c098fa5a6ceb2, tagged 2026-12-01) and Runwire ^4.0.1. Retain PHPForge dev-main@dev because that is the current shared QA/tooling branch; its older 1.02 tag is not a replacement. DBLayer 6.2 owns ArrayKit ^5.4 and CacheLayer ^4.2. Preserve optionality and the existing DBLayer conflict floor; the new development floor is not a claim that historical versions were retested. Checked Runwire 4.0.1 public request/runtime/scope interfaces and DBLayer 6.2's ConnectionRunwire binding and four existing leak-check fields. Update manifest assertions and documentation. CONFIG-02 / COMPAT-02 / DATA-01 / OPS-11: hosted Composer resolution, lowest/stable QA, parity and soak pending on the new head. No gates or dependency revision pins changed.

### B05a — coherent typed ancestor projection

Confirmed by source trace: applyCasts modified the concrete dotted field entry but did not update an explicitly validated array ancestor. Synchronize cast descendants into existing ancestor paths after the direct and wildcard pipelines; preserve the existing flat keys, original validated/safe output, sparse and associative indices, and stripped paths. No implicit parent creation or callback re-execution. Added independent direct/compiled expected arrays for overlapping parent/member/leaf rules, direct-then-wildcard arithmetic, false values, and unknown removal; separately lock down leaf-only flat output. Existing arbitrary parent-cast transformations retain their independent behavior. COMPAT-02 / REQUEST-01 / TYPE-01 / SEC-01 / PERF-06: hosted verification pending. Consumer fixtures expecting a nested parent without a parent rule remain a separate handoff, not justification for changing typed() globally.

### B06b — wildcard sanitizer transformation and bounds

Source-traced defect: flattenData includes parent arrays and every original descendant; applyWildcardPipeline modified snapshot entries, then unflattenData could restore old children after a parent replacement or removal. Traverse the current tree per wildcard pipeline instead, retaining direct-first and declaration order, existing flat-input normalization for dotted payloads, sparse keys, and caller input. Ordinary nested trees no longer require flatten/unflatten copies for wildcard sanitization. Check configured bounds before and after wildcard pipelines, preventing a later pipeline from traversing an oversized transformed subtree. Direct/compiled regression covers parent replacement and removal, subsequent leaf normalization, array-to-scalar replacement, flat dotted input and bound rejection before later callback invocation. REQUEST-01 / MEM-01 / SEC-01 / TYPE-01 / PERF-06: hosted verification pending. Dotted canonicalization's logical-depth limit remains a separate B07 review item.

### B05b — prune unknowns in all independently validated parents

Hosted B05a release guard [143199688512](https://github.com/infocyph/ReqShield/actions/runs/46804706692/job/143199688512) exposed a real pre-existing unknown-projection defect: rows.2.private was removed from rows but retained in the separately flattened rows.2 array. Reuse pruneParentPath for every concrete ancestor and unset the exact flat key before validation. The B05a regression now also asserts raw and safe intermediate parent arrays; no assertion is relaxed. The analyzer [143199777642](https://github.com/infocyph/ReqShield/actions/runs/46804707080/job/143199777642) reported one PHPStan complexity finding (18 vs 12), zero Psalm. Split the wildcard cast loop once per pattern, not per field; preserve cast order and exception contract. TYPE-01 / REQUEST-01 / SEC-01 / STRUCT-01 / FLOW-02: current-head CI pending. Prior dependency upgrade 3ca91b9 passed matrix 46804421811, guard 46804421466, DB parity 46804421269 and docs 46804421419; soak was cancelled by the next commit, so combined final-head soak is still required.

### B06c — residual quality corrections after regression coverage

At 8443714, release guard [143201940223](https://github.com/infocyph/ReqShield/actions/runs/46805370934/job/143201940223) passed 395 tests / 4615 assertions, proving the cast projection, intermediate unknown stripping and sanitizer regressions in B05a/b and B06b. PHPStan found three by-reference key-type mismatches and one sanitizer-method cognitive complexity finding (14 vs 12); Psalm reported the corresponding reference constraint; Rector [143202009501](https://github.com/infocyph/ReqShield/actions/runs/46805371376/job/143202009501) requested array_any for dotted-key detection. Preserve root key types via a truthful generic parameter/output contract: pruning changes descendants only, never root keys. Separate wildcard input preparation from pipeline execution and use the typed native short-circuit helper. No checks or assertions weakened. FLOW-02 / TYPE-01 / STRUCT-01 / PERF-06: current-head CI pending.

### B05c — unify nested removal across flat and nested parent copies

B06c release guard [143203075819](https://github.com/infocyph/ReqShield/actions/runs/46805707953/job/143203075819) reports zero PHPStan findings but one Psalm reference-constraint diagnostic on the generic parent-map mutation. Rather than broaden or assert a root key type, remove each actual path and traverse only existing array-valued prefixes in removeNestedPath, including independently flattened intermediate ancestors. Reuse that operation for stripping prepared data, restore the original protected pruneParentPath annotation for validated data, and preserve all regression assertions. Each recursive step consumes a concrete path segment. TYPE-01 / SEC-01 / FLOW-02: current-head verification pending.

### B06d — native regex delimiter parser

Verified f3b86b4: all six workflows passed (standards 46806184035, acceptance 46806183574, DB parity 46806183627, docs 46806183647, soak 46806183534, FPM 46806183651). 395 tests / 4615 assertions; PHPStan and Psalm zero across PHP 8.4/8.5/8.6. Composer resolved DBLayer 6.2, Runwire 4.0.1, ArrayKit 5.4.0 and CacheLayer 4.2. Replace the final internal parser's per-character token/state helpers with offset-based scanning. PHP's native ext/pcre/php_pcre.c delimiter scanner counts paired delimiters and skips escapes before PCRE interprets classes. The previous parser stopped at the first inner paired delimiter, treated a pipe opener as a separator and confused quoted brackets with classes. Preserve the public parse/split/cache contract, pipe rule order, negative regex and native validation errors. Independent direct/compiled tests cover paired delimiters, escaped characters, pipe delimiters, quoted brackets and Unicode letters/marks; docs explain the consumer fixture distinction. STRUCT-01 / MEM-01 / COMPAT-02 / SEC-01 / FLOW-02: new-head CI pending.

### B07a — logical path bounds and wildcard budget isolation

Source inspection identified three concrete boundaries: physical nesting checks did not count dotted key segments; wildcard budgeting depended on direct-field ordering and counted only unique merged output keys; wildcard-plan cache keys omitted the mutable maxWildcardExpansions setting. Check logical path depth on the existing dotted-input slow path, count each pattern's generated targets against a shared remaining budget, preserve the existing last-definition merge behavior and direct rule order, and include the expansion budget in the plan key. Empty and asterisk-containing wildcard member names cannot be represented safely as concrete paths and are rejected. Regressions cover exact boundary and overflow, overlapping patterns, direct field order, changed limits/reused and separate validators, dotted paths before callbacks, and mutable/compiled sentinel-key rejection. No new request-path scan for ordinary flat input. SEC-01 / REQUEST-01 / MEM-01 / DATA-05 / COMPAT-02 / FLOW-02: hosted verification pending; documented corrections to limit semantics and unsafe member keys.

### B07b — style-gate correction

Hosted B06d guard 143207973625 passed 406 tests / 4691 assertions; PHP 8.4 and 8.5 analysis passed. B07a guard [143208728347](https://github.com/infocyph/ReqShield/actions/runs/46807388882/job/143208728347) passed 412 tests / 4717 assertions. Both guards stopped at Pint (ordered_class_elements in RuleExpressionParser, blank_line_before_statement in NestedValidator). Reorder the final parser's private methods after protected methods, alphabetical within visibility, and separate the wildcard try block. No behavior changes. FLOW-02: final revision verification pending.

### B07c — strict projection with unrelated nested schema paths

The explicit-ancestor shortcut in finalizeValidatedProjection skipped parent pruning for a nested schema when an array field had no declared child, even though strict unknown-field checking can report concrete errors under it. Keep the fast direct-unset path for non-nested plans only; for a nested plan with errors, use existing bounded ancestor pruning. No-error and flat paths retain their existing shortcuts. Mutable/compiled regression asserts that a strict unknown descendant cannot survive in validated, safe or typed output of an unrelated declared array. SEC-01 / REQUEST-01 / PERF-06: current-head CI pending.

### B08a — consolidate nested traversal and native list checks

Guard [143209268367](https://github.com/infocyph/ReqShield/actions/runs/46807551462/job/143209268367) passed behavior/style but PHPStan reports NestedValidator cognitive complexity 83/80 and assertNoConflictingPaths 13/12. Put depth and collision assertions in the existing per-path validation helper rather than add another class; use the same private findValue traversal for extractValue and has, preserving null/missing/wildcard semantics and the targeted lookup fast path. Use array_is_list instead of allocating arrays of keys and indices. Added exact lookup parity tests. Existing public signatures retained (the B07a added optional maxDepth remains). No complexity thresholds changed. STRUCT-01 / MEM-01 / TYPE-01 / FLOW-02: verification pending; shared lookup tuple allocation on explicit nested calls must be considered against existing benchmark/host evidence.

### B08b — eliminate repeated plan-construction array copies

ValidationPlan previously copied an accumulating dependency list on each compiled field, rebuilt the identical input-path set twice, and copied the complete prefix lookup on each added ancestor via a temporary target. Append dependency entries in place, deduplicate once, reuse inputPaths, and write directly into the appropriate prefix map. FieldPlanBuilder likewise appends then deduplicates once when producing the immutable FieldPlan. Preserve first-occurrence ordering, lookup key/value contracts, wildcard regexes and public symbols. Added exact metadata regression. No speculative class removals or altered rule execution order. STRUCT-01 / MEM-01 / PERF-06 / COMPAT-02: verify existing representative benchmarks and host regression on new head; no performance improvement asserted from source inspection alone.

### B09a — align regex schema exports with the native parser

B08b candidate a124d71 passed release guard 46807931876, all Security & Standards jobs 46807932484, native DB parity 46807931890 and docs 46807931907; FPM and soak were still running at review. The previous schema exporter stripped symmetric delimiters with a separate regular expression but returned paired-delimiter patterns verbatim. Reuse the now-correct internal delimiter scanner for extraction and preserve the existing protected normalizer and fallback. The scanner distinguishes missing closing delimiters from a closing delimiter at end of string. Direct JSON Schema/OpenAPI export tests assert exact pattern bodies for nested paired, pipe and escaped delimiters. Document the existing loss of PHP modifiers and dialect differences rather than claim cross-engine equivalence. STRUCT-01 / COMPAT-02 / TYPE-01: hosted verification pending.

### B09b — consumer handoff and migration contract

Historical consumer fixture source c5c5efa and run 45661843498 classified by exact observed assertions:

| Job | Classification | Follow-up |
| --- | --- | --- |
| 139376650621 | DataImport explicitly declares items parent; stale uncast parent confirmed by B05 | New import-style direct/compiled regression (same nested typed values, rejected quantity, request reuse and unknown stripping). Retest published candidate with Foundation/DTO integration. |
| 139376720146 / 139376719809 | Leaf-only contacts/rows rules expect a nested parent despite existing flat public result contract | Fix consumer expected arrays to dotted keys, or explicitly declare and validate parent when nested parent output is intended; retain independent values and unknown-field assertions. Do not manually coerce typed results. |
| 139376717610 | Leaf-only sanitizer expected nested output | New direct/wildcard exact dotted-result and input-immutability regression using the historical payload; separately correct consumer fixture shape. |
| 139376719844 | Actual numeric identity bug (size:2 with size metadata 2048) | B06a verified; preserve historical size-only upload metadata interpretation. Arrays with a numeric size key cannot be disambiguated by the existing size-only API; document explicit count callback for ordinary records. |
| 139376721267 | Correct InputLimitException not caught by ValidationException fixture | Consumer must catch InputLimitException and retain bound assertion. B07a adds changed-limit/cache and exact-budget regressions. |
| 139376722328 / 139376886688 / 139376887427 | Letters-only Bengali pattern excludes combining marks | Correct positive fixture or explicitly request letters plus marks; B06d preserves PCRE semantics and adds separate real delimiter regressions. |

Exact historical installed package version is not established from the logs inspected; the run's artifacts are listed but the package inventory was not recovered. No claim of historical-package replay. Foundation and testbed changes remain outside this PR; no external repo mutation. B09 updates README/security/migration/size docs. Typed protected cache constants are a real subclass BC break; disclose before selecting release version (major under strict SemVer unless compatibility is restored or a different policy is explicitly accepted). No version bump/tag/merge performed.

### B10a — qualify against the immediate published predecessor

Extend existing hosted FPM workflow into two independent non-fail-fast lanes against the exact 3.2 and 3.3.1 tags (3.3.1 ref verified at 552e38a2337c3825d974ffb7cc42740308210544). Preserve identical endpoint, 10-second windows, three trials, concurrency 1/4/8, successful-response checks, 2% regression threshold and 5% variation threshold. Baseline-specific artifact names and report labels avoid misleading comparisons. No benchmark gate weakened; docs distinguish HTTP fixture coverage from native DB/soak/component evidence. B10 remains open until latest revision's full checks and post-publication consumer qualification. PERF-01–07 / OPS-11 / FLOW-02 pending verification.

### B07d — normalize flat wildcard input before expansion

All six workflows passed on 595ebda: standards 46808683838, guard 46808683508 (420 tests / 4778 assertions, zero PHPStan and zero blocking Psalm; 209 informational notices), docs 46808683439, native DB parity 46808683312, soak 46808683553 (300s / 28363 requests / 1493 cancellations / 12 MiB / zero active tasks), FPM 46808683523 (both lanes accepted; 3.2 delta -1.70/-0.18/-1.02%, 3.3.1 -0.60/+0.40/-0.70%, concurrency 1/4/8). Source review found root dotted wildcard input could generate no concrete fields unless a wildcard sanitizer normalized it. Normalize root dotted paths before the shape key/expansion, preserving literal nested wildcard keys for rejection and rechecking bounds after canonicalization. Reject scalar-prefix conflicts on the existing dotted-input slow path, regardless of input order. Reuse normalization in wildcard sanitizers instead of flatten/unflatten of all nested keys. Added mutable/compiled coverage for valid, invalid, stripped and duplicate inputs and unsafe nested member keys. SEC-01 / REQUEST-01 / TYPE-01 / COMPAT-02 / PERF-06: current-head hosted verification pending.

### B07e — wildcard normalization style correction

Release guard 46810008727 / job 143217558075 passed 423 tests / 4796 assertions, including the new flat wildcard security regressions, then reported one Pint ordered_class_elements issue in WildcardPath. Move the public normalization method into lexical order and clarify the nullable callback PHPDoc; no behavior changes or thresholds relaxed. Hosted verification pending.

### B02c — declare actual runtime extension and reconcile subclass compatibility

RuleExpressionParser calls ctype_alnum/ctype_space unconditionally, while composer.json omitted ext-ctype. Declare the already-used native extension and assert the manifest contract; update installation, README and migration notes. Checked baseline 733b54e and the current Validator/ActiveUrl/SchemaCompiler declarations: three Validator cache constants plus ActiveUrl::MAX_DNS_CACHE_ENTRIES gained native int types; SchemaCompiler::MAX_RESOLVED_RULE_CACHE was already typed. Correct the migration list and recommend a major version under strict SemVer without tagging, publishing or choosing an authorized release number. TYPE-01 / CONFIG-02 / COMPAT-02: hosted verification pending. Optional DBLayer/Runwire and their version floors remain unchanged.

### B08c — structural/quality closeout, preserve extension contracts

Baseline tree 733b54e and current tree 45fb46f contain 193 runtime source files (131 rule/abstract rule files, 62 other runtime files), unchanged in count; 163 runtime files modified and no source symbols/files removed at tree level. The sole added tracked file is this plan. Review grouped runtime ownership: database provider and batch executor retain distinct query/dispatch duties; Runwire execution and validation-plan/snapshot types own lifecycle and cache boundaries; built-in rule classes and protected hooks are extension contracts, not removal candidates simply because small. Shared value stringification, slug conversion, name mapping, LRU and schema-node handling have distinct reusable responsibilities. Remove duplicate short-name extraction from SchemaCompiler (RuleNameResolver already owns it) and count error messages directly without materializing all error text. Exact count regression added. Two review-thread test cases now narrow their real array/object invariant before assignment, not after; no assertion is weakened. Remaining mixed source assignments intentionally store arbitrary user values/callback results/schema definitions; do not narrow or suppress them just to silence informational SARIF comments. Full file-by-file semantic signoff remains open; this is a grouped structural review plus verified baseline tree comparison, not a claim of complete manual inspection. STRUCT-01 / MEM-01 / TYPE-01 / FLOW-02: hosted verification pending.

### B08d — measured host regression correction

Candidate 6eb3a01 passed release guard 46810371544 (424 tests / 4807 assertions; zero blocking PHPStan/Psalm, 209 informational notices), all matrix standards 46810370080, native DB parity and docs. All 72 PR review threads resolved, with the two typed test assertions changed and ten intentional mixed-value threads replied to and reconciled; no SARIF alert dismissed. However host run 46810369355 failed stable comparisons: vs 3.2 concurrency 1 -3.34% (job 143218878936), vs 3.3.1 concurrency 8 -2.42% (job 143218879326). Do not waive or rerun until addressing avoidable work. The host endpoint validates the same small nested schema 24 times per request. Avoid root-key array allocation and per-call bounds closure when no dotted path is present; still recheck canonicalized data on the slow path. Avoid indexed-field regex normalization on every field when no aliases/patterns exist. Restore direct error-key removal on nested schemas with no declared ancestor, no after callback, and no strict unknown-field errors (allow/strip policy); strict nested regression still uses ancestor pruning. Existing B07d security and B07c strict tests remain unchanged. The new internal wildcard helper introduced in this PR has no prior published contract. PERF-01 / MEM-01 / SEC-01 / STRUCT-01: repeat both baseline lanes, full gates unchanged.

### B06e — finish built-in input boundary review

Read the implementation/control-flow inventory of all 131 files in src/Rules at 62d21d0, including 18 Abstract* types and concrete rule families, and compared the published contract of the discovered input boundary defects. Fix final-newline acceptance in the five ASCII/hex/ULID anchored patterns without changing custom regex semantics; make digits_between obey the same ASCII digit contract as digits/min_digits/max_digits; reject NUL-bearing date_format input rather than throw native ValueError; require numeric reference operands for gt/gte/lt/lte rather than PHP cross-type comparison; handle incompatible backed enum input as validation failure and reject non-case enum constants. New direct/compiled regressions cover all five pattern rules, numeric/reference/Unicode/whitespace/date boundaries and named/backed enum values. No source type/file additions, no public rule signatures changed. Document numeric/digit semantics. Existing UUID selector and exact floating multiple_of semantics are outside the reported fixture defects; do not claim new version/decimal support. SEC-01 / TYPE-01 / COMPAT-02 / FLOW-02: hosted verification pending.

### B06f — final fixture namespace and tracker reconciliation

On c94a521, release guard 46811807812/job 143223627780 ran 435 tests / 4896 assertions successfully, then failed only on Psalm InternalClass in the new root-namespace enum regression. All six QA and three benchmark jobs passed, PHPStan reported zero blocking findings, and all three PHP analysis jobs reported the same fixture namespace violation. Move the complete regression unchanged into the existing namespaced NewFeatureScopeTest, which already imports ReqShieldStatus; no fixture visibility, assertion, or analyzer policy change. FLOW-02 / TYPE-01.

Historical version evidence: all nine original failing consumer artifacts recovered from run 45661843498 and each package inventory identifies ReqShield 3.3.1, Foundation 4.0.1, DBLayer 6.1.4 and Runwire 3.1. Confirmed classifications, artifact IDs and required consumer retests are recorded in infbyte-app-experiment feedbacks/reqshield.md, commit d8cd0ca3d3e5a2bed3515c5d16c4a73306375333. This is evidence of original execution, not a claim that the published-package consumer matrix has been rerun. No consumer fixture assertions or frozen matrix definitions were modified.

Closeout review: all 193 runtime files (131 rule/abstract files, 62 other runtime files) inspected structurally with targeted semantic inspection of affected paths; no blanket claim of exhaustive line-by-line proof. All 13 engineering families reviewed for applicable boundaries. EXEC/CORE: preserve extension contracts and scope; FLOW: unweakened hosted gates; COMPAT/TYPE: direct/compiled regressions and explicit typed constants migration; STRUCT: retain public classes, remove proven redundant work; REQUEST/MEM: bounded normalization and cache/worker checks; SEC: native regex/Unicode and upload/input boundaries; DATA: engine parity and isolation; OBS: preserve errors and callback metadata; CONFIG: native extension and dependency requirements; OPS/PERF: matched host lanes and soak required on final code. No unrelated issuance, administrative migration or new infrastructure work is owned by ReqShield. Guard and standards were green on 62d21d0, as were native DB parity and documentation; final performance evidence must be for the final revision. Recommend 4.0.0 under strict SemVer for the three Validator and one ActiveUrl protected constant type changes; release number, merge, tag and publish remain unauthorized. Published-package consumer verification remains a downstream post-publication dependency. Final exact-SHA run results should be posted on PR #23 to avoid changing the verified revision merely to record its certificate.
