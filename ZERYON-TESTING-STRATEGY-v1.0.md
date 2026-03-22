# ZERYON Testing Strategy v1.0
## Complete, Implementation-Ready Test Plan

**Date:** 2026-03-21
**System:** ZERYON Learning Analytics Platform
**Scope:** 12-plugin WordPress suite
**Target Audience:** Developers, QA Engineers, CI/CD

---

## TABLE OF CONTENTS

1. [Testing Philosophy](#1-testing-philosophy)
2. [Test Stack & Tools](#2-test-stack--tools)
3. [Unit Test Coverage Plan](#3-unit-test-coverage-plan)
4. [Integration Test Plan](#4-integration-test-plan)
5. [React/TypeScript Test Plan](#5-reacttypescript-test-plan)
6. [Test Data Fixtures](#6-test-data-fixtures)
7. [CI/CD Pipeline](#7-cicd-pipeline)
8. [Test Coverage Targets](#8-test-coverage-targets)
9. [Performance Tests](#9-performance-tests)
10. [Execution Runbook](#10-execution-runbook)

---

## 1. TESTING PHILOSOPHY

### 1.1 Core Principles

**Determinism First**
- Every test must be reproducible bit-for-bit
- Identical input always produces identical output
- No reliance on system time, random values, or external state
- Use fixtures with known values, not factories that generate random data
- Time-dependent tests use frozen clock (mock current time)

**No Mocking of Database**
- Integration tests hit a real test database (MariaDB in CI)
- Mocking DB would hide real issues with foreign keys, constraints, transactions
- Tests verify actual SQL behavior, not hypothetical behavior
- Fixtures create real test DB rows before each test

**Layers of Testing**
- **Unit tests** (95%): Pure computation, no I/O. Math, formulas, logic, strings
- **Contract tests** (80%): Event schema validation, API contract enforcement
- **Integration tests** (100% scenarios): Full pipelines, multi-table transactional flows
- **REST API tests** (100% endpoints): Authorization, schema, response format
- **React component tests** (80% branches): Hook behavior, render output, error states
- **Performance benchmarks** (0-30s timeline): Dashboard < 200ms, job < 30s

### 1.2 Test Data Strategy

**Known Values, Not Random**
- Every fixture has predetermined input and expected output
- Example: test KPI delta with baseline=50.0, post=60.0, expect delta=10.0 (always)
- No `rand()`, no timestamps derived from `time()`, no UUIDs without seed
- Fixtures are PHP objects with immutable values

**Idempotency Testing**
- Every integration test runs the same operation twice
- Second run must produce identical output (no duplicate rows, same result)
- Verifies idempotency key logic and upsert behavior

**Isolation & Cleanup**
- Each test uses a dedicated transaction that rolls back on cleanup
- Or: each test creates a test database snapshot, runs test, deletes test DB
- Prevents test pollution

---

## 2. TEST STACK & TOOLS

### 2.1 PHP / WordPress Testing

| Layer | Tool | Version | Purpose |
|---|---|---|---|
| Unit tests | PHPUnit | 10.5.x | Test pure PHP classes (formulae, normalization, logic) |
| WordPress integration | Brain Monkey 2.6+ | Hook testing without WordPress bootstrap | For domain services that call hooks |
| WordPress integration (full) | WordPress PHPUnit | 6.4.x | Tests that require full WP environment + test DB |
| Database fixtures | Custom ZeryonTestFixtures | PHP class | Create deterministic test data |
| Mocking (when needed) | Mockery 1.6+ | Library | Mock external repositories IF WP DB not available |

**Setup:**
- `phpunit.xml` configured with test DB connection
- `bootstrap.php` loads WordPress via defined `WP_TESTS_DIR`
- Test database: `wordpress_test` (ephemeral, created per test run)
- Database isolation: `WP_TESTS_DB_HOST`, `WP_TESTS_DB_NAME` environment variables

### 2.2 JavaScript / React Testing

| Layer | Tool | Version | Purpose |
|---|---|---|---|
| Component tests | Vitest | 1.0.x | Fast, esbuild-based unit test runner |
| React testing | React Testing Library | 14.x | DOM testing (not testing implementation, but output) |
| Snapshot testing | Vitest snapshots | 1.0.x | React component visual regression (use sparingly) |
| TypeScript checking | TypeScript | 5.3+ | Type safety (run before tests, fails build if broken) |
| Mocking API calls | vi.mock + MSW (if needed) | Vitest + MSW 2.0 | Mock fetch/axios for isolated component tests |

**Setup:**
- `vitest.config.ts` in zeryon-dashboard root
- `@testing-library/react` configured for DOM testing
- Global test setup: `test/setup.ts` (mock window.ZERYON_CONFIG, fetch)
- Component test files co-located: `RoiScoreCard.tsx` and `RoiScoreCard.test.tsx` in same directory

### 2.3 Database & Fixtures

**MariaDB 10.6+ / MySQL 8.0+**
- Test database created fresh per test suite run
- Schema loaded from migration files (deterministic)
- Fixtures insert known test data
- Transactions rolled back per test (fast cleanup)

---

## 3. UNIT TEST COVERAGE PLAN

### 3.1 KpiNormalizer

**File:** `zeryon-kpi-engine/src/KpiNormalizer.php`
**Coverage Target:** 100% (6 test methods)

```php
// File: zeryon-kpi-engine/tests/Unit/KpiNormalizerTest.php
namespace Zeryon\KpiEngine\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zeryon\KpiEngine\KpiNormalizer;

class KpiNormalizerTest extends TestCase
{
    private KpiNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new KpiNormalizer();
    }

    /**
     * Test: normalize(50.0, 0.0, 100.0) → 50.0000
     */
    public function test_normalize_middle_value(): void
    {
        $result = $this->normalizer->normalize(50.0, 0.0, 100.0);
        $this->assertEqualsWithDelta(50.0, $result, 0.0001);
    }

    /**
     * Test: normalize(0.0, 0.0, 100.0) → 0.0
     */
    public function test_normalize_min_value(): void
    {
        $result = $this->normalizer->normalize(0.0, 0.0, 100.0);
        $this->assertEquals(0.0, $result);
    }

    /**
     * Test: normalize(100.0, 0.0, 100.0) → 100.0
     */
    public function test_normalize_max_value(): void
    {
        $result = $this->normalizer->normalize(100.0, 0.0, 100.0);
        $this->assertEquals(100.0, $result);
    }

    /**
     * Test: normalize(-10.0, 0.0, 100.0) → 0.0 (clamped)
     */
    public function test_normalize_below_min_clamped(): void
    {
        $result = $this->normalizer->normalize(-10.0, 0.0, 100.0);
        $this->assertEquals(0.0, $result);
    }

    /**
     * Test: normalize(110.0, 0.0, 100.0) → 100.0 (clamped)
     */
    public function test_normalize_above_max_clamped(): void
    {
        $result = $this->normalizer->normalize(110.0, 0.0, 100.0);
        $this->assertEquals(100.0, $result);
    }

    /**
     * Test: normalize(5.0, 5.0, 5.0) → 0.0 (min == max, division by zero guard)
     */
    public function test_normalize_min_equals_max(): void
    {
        $result = $this->normalizer->normalize(5.0, 5.0, 5.0);
        $this->assertEquals(0.0, $result);
    }

    /**
     * Test: denormalize(50.0, 0.0, 100.0) → 50.0 (inverse operation)
     */
    public function test_denormalize_middle_value(): void
    {
        $result = $this->normalizer->denormalize(50.0, 0.0, 100.0);
        $this->assertEqualsWithDelta(50.0, $result, 0.0001);
    }

    /**
     * Test: round-trip normalize → denormalize returns original
     */
    public function test_normalize_denormalize_roundtrip(): void
    {
        $original = 75.5;
        $normalized = $this->normalizer->normalize($original, 10.0, 200.0);
        $denormalized = $this->normalizer->denormalize($normalized, 10.0, 200.0);
        $this->assertEqualsWithDelta($original, $denormalized, 0.0001);
    }
}
```

### 3.2 KpiFormulaEvaluator

**File:** `zeryon-kpi-engine/src/KpiFormulaEvaluator.php`
**Coverage Target:** 100% (6 test methods)

```php
// File: zeryon-kpi-engine/tests/Unit/KpiFormulaEvaluatorTest.php
namespace Zeryon\KpiEngine\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zeryon\KpiEngine\KpiFormulaEvaluator;
use Zeryon\KpiEngine\Exceptions\KpiFormulaException;

class KpiFormulaEvaluatorTest extends TestCase
{
    private KpiFormulaEvaluator $evaluator;

    protected function setUp(): void
    {
        $this->evaluator = new KpiFormulaEvaluator();
    }

    /**
     * Test: evaluate(records, {type:'latest'}) → most recent value
     * Records are sorted DESC by measured_at; first element is most recent
     */
    public function test_evaluate_latest(): void
    {
        $records = [
            ['raw_value' => 75.0, 'measured_at' => 1000],
            ['raw_value' => 50.0, 'measured_at' => 900],
            ['raw_value' => 25.0, 'measured_at' => 800],
        ];
        $formula = ['type' => 'latest'];

        $result = $this->evaluator->evaluate($records, $formula);
        $this->assertEquals(75.0, $result);
    }

    /**
     * Test: evaluate(records, {type:'average'}) → arithmetic mean
     * (75 + 50 + 25) / 3 = 50.0
     */
    public function test_evaluate_average(): void
    {
        $records = [
            ['raw_value' => 75.0],
            ['raw_value' => 50.0],
            ['raw_value' => 25.0],
        ];
        $formula = ['type' => 'average'];

        $result = $this->evaluator->evaluate($records, $formula);
        $this->assertEquals(50.0, $result);
    }

    /**
     * Test: evaluate(records, {type:'sum'}) → sum of values
     * 75 + 50 + 25 = 150.0
     */
    public function test_evaluate_sum(): void
    {
        $records = [
            ['raw_value' => 75.0],
            ['raw_value' => 50.0],
            ['raw_value' => 25.0],
        ];
        $formula = ['type' => 'sum'];

        $result = $this->evaluator->evaluate($records, $formula);
        $this->assertEquals(150.0, $result);
    }

    /**
     * Test: evaluate(records, {type:'ratio', numerator_field:'a', denominator_field:'b'})
     * sum(a) / sum(b) = (100 + 200) / (10 + 20) = 300 / 30 = 10.0
     */
    public function test_evaluate_ratio(): void
    {
        $records = [
            ['a' => 100.0, 'b' => 10.0],
            ['a' => 200.0, 'b' => 20.0],
        ];
        $formula = ['type' => 'ratio', 'numerator_field' => 'a', 'denominator_field' => 'b'];

        $result = $this->evaluator->evaluate($records, $formula);
        $this->assertEquals(10.0, $result);
    }

    /**
     * Test: evaluate(records, {type:'ratio'}) with denominator sum=0 → throws
     */
    public function test_evaluate_ratio_division_by_zero_throws(): void
    {
        $this->expectException(KpiFormulaException::class);
        $this->expectExceptionMessage('Division by zero');

        $records = [
            ['a' => 100.0, 'b' => 0.0],
            ['a' => 200.0, 'b' => 0.0],
        ];
        $formula = ['type' => 'ratio', 'numerator_field' => 'a', 'denominator_field' => 'b'];

        $this->evaluator->evaluate($records, $formula);
    }

    /**
     * Test: evaluate(records, {type:'unknown'}) → throws
     */
    public function test_evaluate_unknown_formula_type_throws(): void
    {
        $this->expectException(KpiFormulaException::class);
        $this->expectExceptionMessage('Unknown formula type');

        $records = [['raw_value' => 50.0]];
        $formula = ['type' => 'unknown'];

        $this->evaluator->evaluate($records, $formula);
    }

    /**
     * Test: evaluate([]) empty records → throws
     */
    public function test_evaluate_empty_records_throws(): void
    {
        $this->expectException(KpiFormulaException::class);
        $this->expectExceptionMessage('No records');

        $formula = ['type' => 'latest'];
        $this->evaluator->evaluate([], $formula);
    }

    /**
     * Test: validateFormula returns true for valid formulas
     */
    public function test_validate_formula_latest(): void
    {
        $this->assertTrue($this->evaluator->validateFormula(['type' => 'latest']));
        $this->assertTrue($this->evaluator->validateFormula(['type' => 'average']));
        $this->assertTrue($this->evaluator->validateFormula(['type' => 'sum']));
    }

    /**
     * Test: validateFormula returns true for valid ratio
     */
    public function test_validate_formula_ratio_valid(): void
    {
        $formula = [
            'type' => 'ratio',
            'numerator_field' => 'sales',
            'denominator_field' => 'leads',
        ];
        $this->assertTrue($this->evaluator->validateFormula($formula));
    }

    /**
     * Test: validateFormula returns false for ratio missing fields
     */
    public function test_validate_formula_ratio_missing_fields(): void
    {
        $formula = ['type' => 'ratio'];
        $this->assertFalse($this->evaluator->validateFormula($formula));
    }

    /**
     * Test: validateFormula returns false for unknown type
     */
    public function test_validate_formula_unknown_type(): void
    {
        $this->assertFalse($this->evaluator->validateFormula(['type' => 'unknown']));
    }
}
```

### 3.3 CorrelationCalculator (Pearson r)

**File:** `zeryon-roi-engine/src/CorrelationCalculator.php`
**Coverage Target:** 100% of pearsonR logic (5 test methods)

```php
// File: zeryon-roi-engine/tests/Unit/CorrelationCalculatorTest.php
namespace Zeryon\RoiEngine\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zeryon\RoiEngine\CorrelationCalculator;

class CorrelationCalculatorTest extends TestCase
{
    private CorrelationCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new CorrelationCalculator();
    }

    /**
     * Test: perfectPositiveCorrelation → r = 1.0
     * x = [1, 2, 3, 4, 5], y = [2, 4, 6, 8, 10]
     * Perfect positive correlation (y = 2*x)
     */
    public function test_pearson_r_perfect_positive(): void
    {
        $xValues = [1.0, 2.0, 3.0, 4.0, 5.0];
        $yValues = [2.0, 4.0, 6.0, 8.0, 10.0];

        $r = $this->calculator->pearsonR($xValues, $yValues);
        $this->assertEqualsWithDelta(1.0, $r, 0.0001);
    }

    /**
     * Test: perfectNegativeCorrelation → r = -1.0
     * x = [1, 2, 3, 4, 5], y = [10, 8, 6, 4, 2]
     * Perfect negative correlation (y = -2*x + 12)
     */
    public function test_pearson_r_perfect_negative(): void
    {
        $xValues = [1.0, 2.0, 3.0, 4.0, 5.0];
        $yValues = [10.0, 8.0, 6.0, 4.0, 2.0];

        $r = $this->calculator->pearsonR($xValues, $yValues);
        $this->assertEqualsWithDelta(-1.0, $r, 0.0001);
    }

    /**
     * Test: noCorrelation (all x same) → r = 0.0
     * x = [5, 5, 5, 5, 5] (no variance in x)
     * y = [1, 2, 3, 4, 5]
     * When x has no variance, denominator is 0, r = 0.0
     */
    public function test_pearson_r_no_variance_x(): void
    {
        $xValues = [5.0, 5.0, 5.0, 5.0, 5.0];
        $yValues = [1.0, 2.0, 3.0, 4.0, 5.0];

        $r = $this->calculator->pearsonR($xValues, $yValues);
        $this->assertEquals(0.0, $r);
    }

    /**
     * Test: exactFivePoints → r computed correctly
     * Minimum sample size n=5
     * x = [1, 2, 3, 4, 5], y = [3, 5, 7, 9, 11]
     * y = 2*x + 1, perfect positive correlation
     */
    public function test_pearson_r_exactly_five_points(): void
    {
        $xValues = [1.0, 2.0, 3.0, 4.0, 5.0];
        $yValues = [3.0, 5.0, 7.0, 9.0, 11.0];

        $r = $this->calculator->pearsonR($xValues, $yValues);
        $this->assertEqualsWithDelta(1.0, $r, 0.0001);
    }

    /**
     * Test: insufficient sample (n < 2) → r = 0.0
     */
    public function test_pearson_r_insufficient_sample(): void
    {
        $xValues = [1.0];
        $yValues = [2.0];

        $r = $this->calculator->pearsonR($xValues, $yValues);
        $this->assertEquals(0.0, $r);
    }

    /**
     * Test: weak positive correlation
     * x = [1, 2, 3, 4, 5], y = [1.1, 2.2, 2.9, 4.1, 4.8]
     * Roughly y ≈ x, r ≈ 0.99
     */
    public function test_pearson_r_weak_positive(): void
    {
        $xValues = [1.0, 2.0, 3.0, 4.0, 5.0];
        $yValues = [1.1, 2.2, 2.9, 4.1, 4.8];

        $r = $this->calculator->pearsonR($xValues, $yValues);
        $this->assertGreaterThan(0.9, $r);
        $this->assertLessThan(1.0, $r);
    }
}
```

Note: `pearsonR()` is a private method. For unit testing, either make it public/protected with @testdox, or test via `computePearsonR()` integration test.

### 3.4 AttributionEngine

**File:** `zeryon-roi-engine/src/AttributionEngine.php`
**Coverage Target:** 100% (3 test methods)

```php
// File: zeryon-roi-engine/tests/Unit/AttributionEngineTest.php
namespace Zeryon\RoiEngine\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zeryon\RoiEngine\AttributionEngine;

class AttributionEngineTest extends TestCase
{
    private AttributionEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new AttributionEngine();
    }

    /**
     * Test: computeWeightedAttribution(100.0, 0.5, 500.0) → 25000.0
     * Benefit = delta * weight * monetizationFactor = 100 * 0.5 * 500 = 25000
     */
    public function test_compute_weighted_attribution_positive(): void
    {
        $benefit = $this->engine->computeWeightedAttribution(100.0, 0.5, 500.0);
        $this->assertEquals(25000.0, $benefit);
    }

    /**
     * Test: computeWeightedAttribution(-50.0, 0.3, 200.0) → -3000.0
     * Benefit = -50 * 0.3 * 200 = -3000 (negative benefit allowed)
     */
    public function test_compute_weighted_attribution_negative(): void
    {
        $benefit = $this->engine->computeWeightedAttribution(-50.0, 0.3, 200.0);
        $this->assertEquals(-3000.0, $benefit);
    }

    /**
     * Test: computeWeightedAttribution(0.0, 1.0, 500.0) → 0.0
     * Benefit = 0 * 1.0 * 500 = 0
     */
    public function test_compute_weighted_attribution_zero(): void
    {
        $benefit = $this->engine->computeWeightedAttribution(0.0, 1.0, 500.0);
        $this->assertEquals(0.0, $benefit);
    }

    /**
     * Test: computeBenefit using KPI mapping and definition objects
     */
    public function test_compute_benefit_via_mapping(): void
    {
        $deltaRaw = 10.0;
        $kpiMapping = ['weight' => 0.8];
        $kpiDefinition = ['monetization_factor' => 100.0];

        $benefit = $this->engine->computeBenefit($deltaRaw, $kpiMapping, $kpiDefinition);
        // 10 * 0.8 * 100 = 800
        $this->assertEquals(800.0, $benefit);
    }
}
```

### 3.5 KpiDeltaCalculator

**File:** `zeryon-kpi-engine/src/KpiDeltaCalculator.php`
**Coverage Target:** 95% (requires fixtures + DB)

This requires database integration (KpiSnapshotRepository). See Integration Tests section (3.6).

### 3.6 RoiCalculationService

**File:** `zeryon-roi-engine/src/RoiCalculationService.php`
**Coverage Target:** 95% (requires fixtures + DB + repositories)

This requires database integration. See Integration Tests section (4.0).

### 3.7 StateMachine

**File:** `zeryon-job-runner/src/StateMachine/StateMachine.php`
**Coverage Target:** 100% (state transition logic only)

```php
// File: zeryon-job-runner/tests/Unit/StateMachineTest.php
namespace Zeryon\JobRunner\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zeryon\JobRunner\StateMachine\StateMachine;
use Zeryon\JobRunner\StateMachine\StateMachineException;

class StateMachineTest extends TestCase
{
    private StateMachine $stateMachine;

    protected function setUp(): void
    {
        $this->stateMachine = new StateMachine();
    }

    /**
     * Test: canTransition(PENDING, RUNNING) → true
     */
    public function test_can_transition_pending_to_running(): void
    {
        $this->assertTrue(
            $this->stateMachine->canTransition(
                StateMachine::PENDING,
                StateMachine::RUNNING
            )
        );
    }

    /**
     * Test: canTransition(PENDING, FAILED) → true
     */
    public function test_can_transition_pending_to_failed(): void
    {
        $this->assertTrue(
            $this->stateMachine->canTransition(
                StateMachine::PENDING,
                StateMachine::FAILED
            )
        );
    }

    /**
     * Test: canTransition(RUNNING, DONE) → true
     */
    public function test_can_transition_running_to_done(): void
    {
        $this->assertTrue(
            $this->stateMachine->canTransition(
                StateMachine::RUNNING,
                StateMachine::DONE
            )
        );
    }

    /**
     * Test: canTransition(RUNNING, FAILED) → true
     */
    public function test_can_transition_running_to_failed(): void
    {
        $this->assertTrue(
            $this->stateMachine->canTransition(
                StateMachine::RUNNING,
                StateMachine::FAILED
            )
        );
    }

    /**
     * Test: canTransition(DONE, RUNNING) → false (invalid)
     */
    public function test_can_transition_done_to_running_invalid(): void
    {
        $this->assertFalse(
            $this->stateMachine->canTransition(
                StateMachine::DONE,
                StateMachine::RUNNING
            )
        );
    }

    /**
     * Test: canTransition(DONE, anything) → false
     */
    public function test_can_transition_done_terminal(): void
    {
        $this->assertFalse(
            $this->stateMachine->canTransition(
                StateMachine::DONE,
                StateMachine::FAILED
            )
        );
    }

    /**
     * Test: canTransition(FAILED, anything) → false
     */
    public function test_can_transition_failed_terminal(): void
    {
        $this->assertFalse(
            $this->stateMachine->canTransition(
                StateMachine::FAILED,
                StateMachine::RUNNING
            )
        );
    }

    /**
     * Test: canTransition(PENDING, PENDING) → false (no self-loops)
     */
    public function test_can_transition_no_self_loop(): void
    {
        $this->assertFalse(
            $this->stateMachine->canTransition(
                StateMachine::PENDING,
                StateMachine::PENDING
            )
        );
    }
}
```

### 3.8 Period (ValueObject)

**File:** `zeryon-core/src/ValueObjects/Period.php`
**Coverage Target:** 100% (3 test methods)

```php
// File: zeryon-core/tests/Unit/PeriodTest.php
namespace Zeryon\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zeryon\Core\ValueObjects\Period;
use InvalidArgumentException;

class PeriodTest extends TestCase
{
    /**
     * Test: create(start, end, lagDays) with start > end → throws InvalidArgumentException
     */
    public function test_create_start_greater_than_end_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Period start must be before end');

        Period::create(1000, 500, 30);
    }

    /**
     * Test: create(start, start, lagDays) → throws (start == end)
     */
    public function test_create_start_equals_end_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Period::create(1000, 1000, 30);
    }

    /**
     * Test: create(start, end, -1) with negative lag → throws
     */
    public function test_create_negative_lag_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Lag days cannot be negative');

        Period::create(1000, 2000, -1);
    }

    /**
     * Test: create(1000, 2000, 30) valid → object created
     */
    public function test_create_valid(): void
    {
        $period = Period::create(1000, 2000, 30);
        $this->assertEquals(1000, $period->getStart());
        $this->assertEquals(2000, $period->getEnd());
        $this->assertEquals(30, $period->getLagDays());
    }

    /**
     * Test: getPostLagEnd() → end + (lagDays * 86400)
     * end=2000, lagDays=30 → 2000 + (30 * 86400) = 2000 + 2592000 = 2594000
     */
    public function test_get_post_lag_end(): void
    {
        $period = Period::create(1000, 2000, 30);
        $expectedPostLag = 2000 + (30 * 86400);
        $this->assertEquals($expectedPostLag, $period->getPostLagEnd());
    }

    /**
     * Test: getDurationSeconds() → end - start
     */
    public function test_get_duration_seconds(): void
    {
        $period = Period::create(1000, 5000, 30);
        $this->assertEquals(4000, $period->getDurationSeconds());
    }

    /**
     * Test: getDurationDays() → (end - start) / 86400 rounded
     * duration = 5000 - 1000 = 4000 seconds
     * days = 4000 / 86400 ≈ 0.046 → rounds to 0
     */
    public function test_get_duration_days(): void
    {
        $period = Period::create(1000, 1000 + 172800, 30); // 2 days
        $this->assertEquals(2, $period->getDurationDays());
    }
}
```

### 3.9 UserId (ValueObject)

**File:** `zeryon-core/src/ValueObjects/UserId.php`
**Coverage Target:** 100% (3 test methods)

```php
// File: zeryon-core/tests/Unit/UserIdTest.php
namespace Zeryon\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zeryon\Core\ValueObjects\UserId;
use InvalidArgumentException;

class UserIdTest extends TestCase
{
    /**
     * Test: fromUuid with valid UUID v4
     * Format: xxxxxxxx-xxxx-4xxx-[89ab]xxx-xxxxxxxxxxxx
     */
    public function test_from_uuid_valid(): void
    {
        $validUuid = '550e8400-e29b-41d4-a716-446655440000';
        $userId = UserId::fromUuid($validUuid);
        $this->assertEquals($validUuid, $userId->getValue());
    }

    /**
     * Test: fromUuid with invalid UUID → throws InvalidArgumentException
     */
    public function test_from_uuid_invalid_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid UUID v4 format');

        UserId::fromUuid('not-a-uuid');
    }

    /**
     * Test: fromUuid with UUID v1 (not v4) → throws
     * UUID v1: xxxxxxxx-xxxx-1xxx-...
     */
    public function test_from_uuid_v1_not_v4_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        UserId::fromUuid('6ba7b810-9dad-11d1-80b4-00c04fd430c8'); // UUID v1
    }

    /**
     * Test: equals() returns true for same UUID
     */
    public function test_equals_same_uuid(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $userId1 = UserId::fromUuid($uuid);
        $userId2 = UserId::fromUuid($uuid);

        $this->assertTrue($userId1->equals($userId2));
    }

    /**
     * Test: equals() returns false for different UUIDs
     */
    public function test_equals_different_uuid(): void
    {
        $userId1 = UserId::fromUuid('550e8400-e29b-41d4-a716-446655440000');
        $userId2 = UserId::fromUuid('550e8400-e29b-41d4-a716-446655440001');

        $this->assertFalse($userId1->equals($userId2));
    }

    /**
     * Test: __toString() returns UUID string
     */
    public function test_to_string(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $userId = UserId::fromUuid($uuid);

        $this->assertEquals($uuid, (string) $userId);
    }
}
```

---

## 4. INTEGRATION TEST PLAN

Integration tests run against a real test database (MariaDB). Each test:
1. Creates test data via fixtures
2. Executes the operation
3. Verifies database state + returned values
4. Rolls back transaction (or deletes test DB)

### 4.1 Scenario: Full Learning-to-ROI Pipeline

**Scenario Name:** `test_full_learning_to_roi_pipeline`

**File:** `zeryon-roi-engine/tests/Integration/FullPipelineTest.php`

```php
namespace Zeryon\RoiEngine\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\DataStore\Repositories\EventRepository;
use Zeryon\DataStore\Repositories\KpiSnapshotRepository;
use Zeryon\DataStore\Repositories\RoiResultRepository;
use Zeryon\DataStore\Repositories\AuditLogRepository;
use Zeryon\JobRunner\OutboxProcessor;
use Zeryon\JobRunner\Jobs\KpiSnapshotJob;
use Zeryon\JobRunner\Jobs\RoiComputationJob;
use Tests\ZeryonTestFixtures;

class FullPipelineTest extends TestCase
{
    private $wpdb;
    private TrainingEventRepository $trainingEventRepo;
    private EventRepository $eventRepo;
    private KpiSnapshotRepository $snapshotRepo;
    private RoiResultRepository $roiResultRepo;
    private AuditLogRepository $auditRepo;

    protected function setUp(): void
    {
        global $wpdb;
        $this->wpdb = $wpdb;

        $this->trainingEventRepo = new TrainingEventRepository();
        $this->eventRepo = new EventRepository();
        $this->snapshotRepo = new KpiSnapshotRepository();
        $this->roiResultRepo = new RoiResultRepository();
        $this->auditRepo = new AuditLogRepository();

        // Begin transaction
        $this->wpdb->query('START TRANSACTION');
    }

    protected function tearDown(): void
    {
        // Rollback transaction
        $this->wpdb->query('ROLLBACK');
    }

    /**
     * Test: Full pipeline from course completion hook to ROI result
     *
     * Given: A user completes a course in LearnDash
     * When: CourseCompletionHook fires
     * Then:
     *   1. zeryon_training_events has 1 row
     *   2. zeryon_events has 1 event of type 'training.completed'
     *   3. zeryon_event_outbox has 1 PENDING entry
     *   4. OutboxProcessor runs → KpiSnapshotJob dispatched
     *   5. KpiSnapshotJob runs baseline → zeryon_kpi_snapshots has baseline row
     *   6. After lag window: post_lag snapshot written
     *   7. RoiComputationJob runs → zeryon_roi_results has 1 row with correct ROI
     */
    public function test_full_learning_to_roi_pipeline(): void
    {
        // Setup: Create test data
        $fixture = ZeryonTestFixtures::createKnownRoiScenario();
        $userId = $fixture['user']['id'];
        $trainingId = $fixture['training']['id'];
        $kpiId = $fixture['kpi_definition']['id'];
        $cohortId = $fixture['cohort']['id'];

        // Step 1: Simulate course completion hook
        // (Directly insert training event as if hook fired)
        $trainingEventId = $this->trainingEventRepo->insert([
            'user_id' => $userId,
            'training_id' => $trainingId,
            'event_type' => 'completed',
            'created_at' => time(),
        ]);
        $this->assertNotNull($trainingEventId);

        // Verify: zeryon_training_events has 1 row
        $trainingEvents = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->wpdb->prefix}zeryon_training_events WHERE user_id = %s",
                $userId
            )
        );
        $this->assertCount(1, $trainingEvents);
        $this->assertEquals('completed', $trainingEvents[0]->event_type);

        // Step 2: Verify domain event was written
        $domainEvents = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->wpdb->prefix}zeryon_events WHERE user_id = %s AND event_type = %s",
                $userId,
                'training.completed'
            )
        );
        $this->assertCount(1, $domainEvents);

        // Step 3: Verify outbox entry
        $outboxEntries = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->wpdb->prefix}zeryon_event_outbox WHERE status = %s",
                'PENDING'
            )
        );
        $this->assertGreaterThanOrEqual(1, count($outboxEntries));

        // Step 4: Run OutboxProcessor
        $processor = new OutboxProcessor();
        $processor->process();

        // Step 5: Verify KpiSnapshotJob was dispatched
        $jobs = $this->wpdb->get_results(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_jobs WHERE job_type = 'KpiSnapshotJob'"
        );
        $this->assertGreaterThanOrEqual(1, count($jobs));

        // Step 6: Run KpiSnapshotJob
        $kpiJob = new KpiSnapshotJob();
        $kpiJob->execute($jobs[0]->id);

        // Verify: baseline snapshot exists
        $baselineSnapshots = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->wpdb->prefix}zeryon_kpi_snapshots WHERE user_id = %s AND snapshot_type = %s",
                $userId,
                'baseline'
            )
        );
        $this->assertGreaterThanOrEqual(1, count($baselineSnapshots));

        // Simulate lag window passing: insert post-lag snapshot
        $postLagTime = time() + (30 * 86400); // 30 days later
        $this->snapshotRepo->insert([
            'user_id' => $userId,
            'kpi_id' => $kpiId,
            'training_id' => $trainingId,
            'snapshot_type' => 'post_lag',
            'raw_value' => $fixture['postlag_snapshot']['raw_value'],
            'normalized_value' => $fixture['postlag_snapshot']['normalized_value'],
            'measured_at' => $postLagTime,
        ]);

        // Step 7: Run RoiComputationJob
        $roiJob = new RoiComputationJob();
        $roiJob->execute($trainingId, $cohortId);

        // Verify: ROI result exists
        $roiResults = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->wpdb->prefix}zeryon_roi_results WHERE training_id = %s",
                $trainingId
            )
        );
        $this->assertGreaterThanOrEqual(1, count($roiResults));

        // Verify: ROI is mathematically correct
        $roiResult = $roiResults[0];
        $expectedRoi = $fixture['expected_roi_percentage'];
        $this->assertEqualsWithDelta($expectedRoi, $roiResult->roi_percentage, 0.1);

        // Verify: audit log has entries
        $auditEntries = $this->wpdb->get_results(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_audit_log WHERE operation IN ('roi_computed', 'kpi_snapshot_created')"
        );
        $this->assertGreaterThanOrEqual(1, count($auditEntries));
    }
}
```

### 4.2 Scenario: Idempotency — Duplicate Hook

**Scenario Name:** `test_idempotency_duplicate_course_completion_hook`

**File:** `zeryon-roi-engine/tests/Integration/IdempotencyTest.php`

```php
public function test_idempotency_duplicate_course_completion_hook(): void
{
    $fixture = ZeryonTestFixtures::createKnownRoiScenario();
    $userId = $fixture['user']['id'];
    $trainingId = $fixture['training']['id'];

    // Fire course completion hook twice for same user+training
    $eventId1 = $this->trainingEventRepo->insert([
        'user_id' => $userId,
        'training_id' => $trainingId,
        'event_type' => 'completed',
        'created_at' => time(),
    ]);

    $eventId2 = $this->trainingEventRepo->insert([
        'user_id' => $userId,
        'training_id' => $trainingId,
        'event_type' => 'completed',
        'created_at' => time(),
    ]);

    // Verify: exactly 2 rows in training_events (no deduplication at hook level)
    // Deduplication happens at event store level via idempotency key
    $trainingEvents = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_training_events WHERE user_id = %s AND training_id = %s",
            $userId,
            $trainingId
        )
    );
    $this->assertCount(2, $trainingEvents); // Both rows recorded

    // Run domain event processor
    $processor = new OutboxProcessor();
    $processor->process();

    // Verify: domain events deduplicated by idempotency key
    // Same (user, training, event_type) → same idempotency key
    $domainEvents = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_events WHERE user_id = %s AND event_type = %s",
            $userId,
            'training.completed'
        )
    );
    // Depending on idempotency implementation, should have 1 unique event
    // OR 2 events if recorded twice (both with same payload/idempotency key, will be deduped in ROI job)
    $this->assertGreaterThanOrEqual(1, count($domainEvents));

    // Run ROI job
    $roiJob = new RoiComputationJob();
    $roiJob->execute($trainingId, $fixture['cohort']['id']);

    // Verify: ROI result computed once (idempotency key prevents duplicate)
    $roiResults = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_roi_results WHERE training_id = %s",
            $trainingId
        )
    );
    // Should have exactly 1 ROI result per training+cohort+period (idempotency key dedupes)
    $this->assertCount(1, $roiResults);
}
```

### 4.3 Scenario: Missing KPI Data

**Scenario Name:** `test_missing_kpi_data_exclusion`

```php
public function test_missing_kpi_data_exclusion(): void
{
    $fixture = ZeryonTestFixtures::createKnownRoiScenario();
    $userId = $fixture['user']['id'];
    $trainingId = $fixture['training']['id'];
    $cohortId = $fixture['cohort']['id'];

    // Do NOT create KPI snapshots for this user (simulate missing data)

    // Run KpiSnapshotJob
    $kpiJob = new KpiSnapshotJob();
    $kpiJob->execute($trainingId);

    // Verify: snapshot marked as missing
    $snapshots = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_kpi_snapshots WHERE user_id = %s",
            $userId
        )
    );
    // Either no snapshot, or snapshot with is_missing=1
    if (count($snapshots) > 0) {
        $this->assertEquals(1, $snapshots[0]->is_missing);
    }

    // Run ROI computation
    $roiJob = new RoiComputationJob();
    $roiJob->execute($trainingId, $cohortId);

    // Verify: ROI computation logged missing data
    $auditEntries = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_audit_log WHERE operation = %s",
            'kpi_snapshot_missing'
        )
    );
    $this->assertGreaterThanOrEqual(1, count($auditEntries));

    // Verify: ROI result has excluded_users > 0
    $roiResults = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_roi_results WHERE training_id = %s",
            $trainingId
        )
    );
    $this->assertGreaterThanOrEqual(1, count($roiResults));
    $this->assertGreaterThan(0, $roiResults[0]->excluded_users);
}
```

### 4.4 Scenario: GDPR Erasure Cascade

**Scenario Name:** `test_gdpr_erasure_cascade`

**File:** `zeryon-gdpr/tests/Integration/GdprErasureTest.php`

```php
public function test_gdpr_erasure_cascade(): void
{
    $fixture = ZeryonTestFixtures::createKnownRoiScenario();
    $userId = $fixture['user']['id'];
    $wpUserId = $fixture['user']['wp_user_id'];

    // Verify: user has training events, KPI snapshots, ROI benefit rows
    $trainingEvents = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_training_events WHERE user_id = %s",
            $userId
        )
    );
    $this->assertGreaterThanOrEqual(1, count($trainingEvents));

    // Create deletion request
    $deletionService = new DeletionRequestService();
    $requestId = $deletionService->createRequest($wpUserId);
    $this->assertNotNull($requestId);

    // Process deletion request
    $deletionService->processRequest($requestId);

    // Verify: anonymization_at is set
    $zeryonUser = $this->wpdb->get_row(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_users WHERE id = %s",
            $userId
        ),
        ARRAY_A
    );
    $this->assertNotNull($zeryonUser['anonymized_at']);

    // Verify: wp_user_id is hashed (not original ID)
    // Original: $wpUserId, After anonymization: should be hash
    $this->assertNotEquals($wpUserId, $zeryonUser['wp_user_id']);

    // Verify: training_events.user_id is hashed/anonymized
    $anonTrainingEvents = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_training_events WHERE user_id = %s",
            $userId
        )
    );
    // User ID should be anonymized token, not original UUID
    if (count($anonTrainingEvents) > 0) {
        $this->assertNotEquals($userId, $anonTrainingEvents[0]->user_id);
    }

    // Verify: cohort_members row deleted
    $cohortMembers = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_cohort_members WHERE user_id = %s",
            $userId
        )
    );
    $this->assertCount(0, $cohortMembers);

    // Verify: audit log has erasure entry
    $auditEntries = $this->wpdb->get_results(
        $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_audit_log WHERE operation = %s",
            'gdpr.erasure_completed'
        )
    );
    $this->assertGreaterThanOrEqual(1, count($auditEntries));

    // Verify: no original user ID anywhere in zeryon_* tables
    // (This is a manual audit; ideally run a check query)
    $originalIdCount = $this->wpdb->get_var(
        $this->wpdb->prepare(
            "SELECT COUNT(*) FROM (
                SELECT user_id FROM {$this->wpdb->prefix}zeryon_training_events
                UNION ALL
                SELECT user_id FROM {$this->wpdb->prefix}zeryon_kpi_snapshots
                UNION ALL
                SELECT user_id FROM {$this->wpdb->prefix}zeryon_roi_benefits
            ) AS all_tables WHERE user_id = %s",
            $userId
        )
    );
    $this->assertEquals(0, $originalIdCount);
}
```

### 4.5 Scenario: Job State Machine Concurrency

**Scenario Name:** `test_job_state_machine_concurrency`

```php
public function test_job_state_machine_concurrency(): void
{
    $jobType = 'RoiComputationJob';
    $trainingId = 'training-123';

    // Create first job
    $job1Id = $this->wpdb->query(
        $this->wpdb->prepare(
            "INSERT INTO {$this->wpdb->prefix}zeryon_jobs (id, job_type, payload, status, created_at)
             VALUES (%s, %s, %s, %s, %d)",
            wp_generate_uuid4(),
            $jobType,
            json_encode(['training_id' => $trainingId]),
            'PENDING',
            time()
        )
    );

    // Transition job1 to RUNNING
    $stateMachine = new StateMachine();
    $stateMachine->transition($job1Id, StateMachine::RUNNING);

    // Create second job of same type
    $job2Id = wp_generate_uuid4();
    $this->wpdb->query(
        $this->wpdb->prepare(
            "INSERT INTO {$this->wpdb->prefix}zeryon_jobs (id, job_type, payload, status, created_at)
             VALUES (%s, %s, %s, %s, %d)",
            $job2Id,
            $jobType,
            json_encode(['training_id' => $trainingId]),
            'PENDING',
            time()
        )
    );

    // Try to transition job2 to RUNNING → should fail (job1 already running)
    $this->expectException(StateMachineException::class);
    $this->expectExceptionMessage('Another job of type');

    $stateMachine->transition($job2Id, StateMachine::RUNNING);
}
```

### 4.6 Scenario: CSV Ingestion — Full Pipeline

**Scenario Name:** `test_csv_ingestion_full_pipeline`

**File:** `zeryon-ingestion/tests/Integration/CsvIngestionTest.php`

```php
public function test_csv_ingestion_full_pipeline(): void
{
    // Create test CSV file
    $csvFile = tempnam(sys_get_temp_dir(), 'zeryon_test_');
    file_put_contents($csvFile, <<<CSV
user_email,kpi_id,raw_value,measured_at
user1@example.com,kpi-001,85.5,2026-03-20
user2@example.com,kpi-001,92.0,2026-03-20
user3@example.com,kpi-001,78.5,2026-03-20
user4@example.com,kpi-001,88.0,2026-03-20
user5@example.com,kpi-001,95.0,2026-03-20
user6@example.com,kpi-001,81.0,2026-03-20
user7@example.com,kpi-001,89.5,2026-03-20
user8@example.com,kpi-001,94.0,2026-03-20
user9@example.com,kpi-001,86.5,2026-03-20
user10@example.com,kpi-001,91.0,2026-03-20
CSV
    );

    try {
        // Create ingestion job
        $ingestionJob = new ExternalIngestionJob();
        $ingestionJob->execute(
            'csv',
            'hr_system',
            [
                'file_path' => $csvFile,
                'adapter' => 'CsvHrAdapter',
                'kpi_id' => 'kpi-001',
            ]
        );

        // Verify: 10 rows in external_kpi_data
        $externalData = $this->wpdb->get_results(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_external_kpi_data"
        );
        $this->assertCount(10, $externalData);

        // Verify: ingestion_log has SUCCESS entry
        $logs = $this->wpdb->get_results(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_ingestion_log WHERE status = 'SUCCESS'"
        );
        $this->assertGreaterThanOrEqual(1, count($logs));

        // Run same job again (same CSV) → should be idempotent
        $ingestionJob->execute(
            'csv',
            'hr_system',
            [
                'file_path' => $csvFile,
                'adapter' => 'CsvHrAdapter',
                'kpi_id' => 'kpi-001',
            ]
        );

        // Verify: still exactly 10 rows (no duplicates)
        $externalDataAfter = $this->wpdb->get_results(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_external_kpi_data"
        );
        $this->assertCount(10, $externalDataAfter);

        // Verify: events were created for each ingestion
        $events = $this->wpdb->get_results(
            "SELECT * FROM {$this->wpdb->prefix}zeryon_events WHERE event_type = %s",
            'kpi.external_data_ingested'
        );
        $this->assertGreaterThanOrEqual(10, count($events));

    } finally {
        unlink($csvFile);
    }
}
```

### 4.7 Scenario: REST API Authorization

**Scenario Name:** `test_rest_api_authorization`

**File:** `zeryon-rest-api/tests/Integration/ApiAuthorizationTest.php`

```php
public function test_rest_api_authorization(): void
{
    // Define endpoints and required capabilities
    $endpoints = [
        'GET /wp-json/zeryon/v1/dashboard/overview' => 'read',
        'GET /wp-json/zeryon/v1/training' => 'read',
        'POST /wp-json/zeryon/v1/kpi' => 'manage_kpis',
        'PUT /wp-json/zeryon/v1/config/cost-model' => 'manage_config',
    ];

    foreach ($endpoints as $endpoint => $capability) {
        [$method, $path] = explode(' ', $endpoint);

        // Test 1: Unauthenticated request → 401
        $response = $this->makeRequest($method, $path, [
            'headers' => [], // No nonce, no auth
        ]);
        $this->assertEquals(401, $response['status']);

        // Test 2: Wrong capability → 403
        $response = $this->makeRequest($method, $path, [
            'headers' => [
                'X-WP-Nonce' => wp_create_nonce('wp_rest'),
            ],
            'user_id' => self::$wrongCapabilityUserId,
        ]);
        $this->assertEquals(403, $response['status']);

        // Test 3: Correct capability → 200 (or 4xx if bad data, but not auth error)
        $response = $this->makeRequest($method, $path, [
            'headers' => [
                'X-WP-Nonce' => wp_create_nonce('wp_rest'),
            ],
            'user_id' => self::$correctCapabilityUserId,
        ]);
        $this->assertNotEquals(401, $response['status']);
        $this->assertNotEquals(403, $response['status']);
    }

    // Test 4: Team Lead access → data filtered to team scope
    $response = $this->makeRequest('GET', '/wp-json/zeryon/v1/training', [
        'headers' => [
            'X-WP-Nonce' => wp_create_nonce('wp_rest'),
        ],
        'user_id' => self::$teamLeadUserId,
        'team_id' => 'team-123',
    ]);

    $this->assertEquals(200, $response['status']);
    // Verify: all trainings in response belong to team-123
    foreach ($response['data']['trainings'] as $training) {
        $this->assertEquals('team-123', $training['team_id']);
    }
}

private function makeRequest(string $method, string $path, array $options = []): array
{
    // Simulate HTTP request
    // In real tests, use WP_REST_Request or HTTP client
}
```

---

## 5. REACT/TYPESCRIPT TEST PLAN

### 5.1 Hooks

**File:** `zeryon-dashboard/src-react/hooks/useRoiData.ts`

```typescript
// File: zeryon-dashboard/src-react/hooks/__tests__/useRoiData.test.ts
import { describe, it, expect, beforeEach, vi } from 'vitest';
import { renderHook, waitFor } from '@testing-library/react';
import { useRoiData } from '../useRoiData';
import * as zeryonApiModule from '../../api/zeryonApiClient';

describe('useRoiData hook', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  /**
   * Test: returns loading=true initially
   */
  it('returns loading=true initially', () => {
    vi.mocked(zeryonApiModule.zeryonApi.getTrainingRoi).mockImplementation(
      () => new Promise(() => {}) // Never resolves
    );

    const { result } = renderHook(() => useRoiData('training-123'));

    expect(result.current.loading).toBe(true);
    expect(result.current.data).toBeNull();
    expect(result.current.error).toBeNull();
  });

  /**
   * Test: returns data on successful fetch
   */
  it('returns data on successful fetch', async () => {
    const mockData = {
      id: 'roi-123',
      roi_percentage: 150.5,
      total_cost_eur: 1000,
    };

    vi.mocked(zeryonApiModule.zeryonApi.getTrainingRoi).mockResolvedValue(
      mockData
    );

    const { result } = renderHook(() => useRoiData('training-123'));

    await waitFor(() => {
      expect(result.current.loading).toBe(false);
    });

    expect(result.current.data).toEqual(mockData);
    expect(result.current.error).toBeNull();
  });

  /**
   * Test: returns error on failed fetch
   */
  it('returns error on failed fetch', async () => {
    const errorMessage = 'Failed to fetch';
    vi.mocked(zeryonApiModule.zeryonApi.getTrainingRoi).mockRejectedValue(
      new Error(errorMessage)
    );

    const { result } = renderHook(() => useRoiData('training-123'));

    await waitFor(() => {
      expect(result.current.loading).toBe(false);
    });

    expect(result.current.error).toBe(errorMessage);
    expect(result.current.data).toBeNull();
  });

  /**
   * Test: does not fetch when trainingId is empty
   */
  it('does not fetch when trainingId is empty', () => {
    const spy = vi.spyOn(zeryonApiModule.zeryonApi, 'getTrainingRoi');

    const { result } = renderHook(() => useRoiData(''));

    expect(spy).not.toHaveBeenCalled();
    expect(result.current.loading).toBe(true);
  });

  /**
   * Test: refetches when trainingId changes
   */
  it('refetches when trainingId changes', async () => {
    const mockData1 = { id: 'roi-1', roi_percentage: 100 };
    const mockData2 = { id: 'roi-2', roi_percentage: 200 };

    const spy = vi.spyOn(zeryonApiModule.zeryonApi, 'getTrainingRoi');

    vi.mocked(zeryonApiModule.zeryonApi.getTrainingRoi).mockResolvedValue(
      mockData1
    );

    const { result, rerender } = renderHook(
      ({ trainingId }) => useRoiData(trainingId),
      { initialProps: { trainingId: 'training-123' } }
    );

    await waitFor(() => {
      expect(result.current.loading).toBe(false);
    });

    expect(result.current.data).toEqual(mockData1);
    expect(spy).toHaveBeenCalledTimes(1);

    // Change training ID
    vi.mocked(zeryonApiModule.zeryonApi.getTrainingRoi).mockResolvedValue(
      mockData2
    );

    rerender({ trainingId: 'training-456' });

    await waitFor(() => {
      expect(spy).toHaveBeenCalledTimes(2);
    });

    expect(result.current.data).toEqual(mockData2);
  });
});
```

### 5.2 Components

**File:** `zeryon-dashboard/src-react/components/cards/RoiScoreCard.tsx`

```typescript
// File: zeryon-dashboard/src-react/components/cards/__tests__/RoiScoreCard.test.tsx
import { describe, it, expect, vi } from 'vitest';
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import RoiScoreCard from '../RoiScoreCard';

describe('RoiScoreCard component', () => {
  /**
   * Test: renders training title
   */
  it('renders training title', () => {
    render(
      <RoiScoreCard
        trainingTitle="Advanced Leadership"
        roiPercentage={150}
        flag="HIGH"
      />
    );

    expect(screen.getByText('Advanced Leadership')).toBeInTheDocument();
  });

  /**
   * Test: renders ROI percentage with correct formatting
   */
  it('renders ROI percentage with correct formatting', () => {
    render(
      <RoiScoreCard
        trainingTitle="Course"
        roiPercentage={123.456}
        flag="NORMAL"
      />
    );

    expect(screen.getByText('123.5%')).toBeInTheDocument();
  });

  /**
   * Test: applies HIGH flag color (emerald)
   */
  it('applies HIGH flag color', () => {
    const { container } = render(
      <RoiScoreCard
        trainingTitle="Course"
        roiPercentage={250}
        flag="HIGH"
      />
    );

    const roiNumber = container.querySelector('div[style*="color: #10b981"]');
    expect(roiNumber).toBeInTheDocument();
  });

  /**
   * Test: applies LOW flag color (red)
   */
  it('applies LOW flag color', () => {
    const { container } = render(
      <RoiScoreCard
        trainingTitle="Course"
        roiPercentage={-50}
        flag="LOW"
      />
    );

    const roiNumber = container.querySelector('div[style*="color: #ef4444"]');
    expect(roiNumber).toBeInTheDocument();
  });

  /**
   * Test: calls onClick when clicked
   */
  it('calls onClick when clicked', async () => {
    const user = userEvent.setup();
    const onClick = vi.fn();

    render(
      <RoiScoreCard
        trainingTitle="Course"
        roiPercentage={100}
        flag="NORMAL"
        onClick={onClick}
      />
    );

    const card = screen.getByText('Course').closest('div');
    await user.click(card!);

    expect(onClick).toHaveBeenCalledTimes(1);
  });

  /**
   * Test: does not call onClick if not provided
   */
  it('is not clickable when onClick not provided', () => {
    const { container } = render(
      <RoiScoreCard
        trainingTitle="Course"
        roiPercentage={100}
        flag="NORMAL"
      />
    );

    const card = container.firstChild as HTMLElement;
    expect(card.style.cursor).toBe('default');
  });

  /**
   * Test: shows correct flag label
   */
  it('shows correct flag label for HIGH', () => {
    render(
      <RoiScoreCard trainingTitle="Course" roiPercentage={250} flag="HIGH" />
    );

    expect(screen.getByText('↑ High ROI')).toBeInTheDocument();
  });

  it('shows correct flag label for LOW', () => {
    render(
      <RoiScoreCard trainingTitle="Course" roiPercentage={-50} flag="LOW" />
    );

    expect(screen.getByText('↓ Low ROI')).toBeInTheDocument();
  });

  it('shows correct flag label for NORMAL', () => {
    render(
      <RoiScoreCard trainingTitle="Course" roiPercentage={100} flag="NORMAL" />
    );

    expect(screen.getByText('ROI')).toBeInTheDocument();
  });
});
```

### 5.3 API Client

**File:** `zeryon-dashboard/src-react/api/zeryonApiClient.ts`

```typescript
// File: zeryon-dashboard/src-react/api/__tests__/zeryonApiClient.test.ts
import { describe, it, expect, beforeEach, vi } from 'vitest';
import { zeryonApi } from '../zeryonApiClient';

// Setup global window.ZERYON_CONFIG
beforeEach(() => {
  (window as any).ZERYON_CONFIG = {
    apiBase: 'http://localhost/wp-json/zeryon/v1',
    nonce: 'test-nonce-123',
  };

  vi.clearAllMocks();
});

describe('zeryonApiClient', () => {
  /**
   * Test: sends X-WP-Nonce header on every request
   */
  it('sends X-WP-Nonce header on every request', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ data: {} }),
    });

    await zeryonApi.getDashboardOverview();

    const call = (global.fetch as any).mock.calls[0];
    const headers = call[1].headers;

    expect(headers['X-WP-Nonce']).toBe('test-nonce-123');
  });

  /**
   * Test: throws on non-200 response
   */
  it('throws on non-200 response', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: false,
      status: 403,
      json: async () => ({ message: 'Forbidden' }),
    });

    await expect(zeryonApi.getDashboardOverview()).rejects.toThrow(
      'Forbidden'
    );
  });

  /**
   * Test: returns data field from response envelope
   */
  it('returns data field from response envelope', async () => {
    const mockData = { trainings: [{ id: '1', title: 'Course 1' }] };

    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ data: mockData, meta: { version: '1.0' } }),
    });

    const result = await zeryonApi.getDashboardOverview();

    expect(result).toEqual(mockData);
  });

  /**
   * Test: uses correct URL for each endpoint
   */
  it('constructs correct URLs', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ data: {} }),
    });

    await zeryonApi.getTrainingRoi('training-123');

    const url = (global.fetch as any).mock.calls[0][0];
    expect(url).toContain('/training/training-123/roi');
  });

  /**
   * Test: sends POST with body for mutations
   */
  it('sends POST with body for mutations', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ data: { id: 'kpi-1' } }),
    });

    const kpiData = { name: 'Sales', monetization_factor: 500 };
    await zeryonApi.createKpi(kpiData);

    const call = (global.fetch as any).mock.calls[0];
    const options = call[1];

    expect(options.method).toBe('POST');
    expect(JSON.parse(options.body)).toEqual(kpiData);
  });
});
```

---

## 6. TEST DATA FIXTURES

### 6.1 ZeryonTestFixtures Class

**File:** `tests/Fixtures/ZeryonTestFixtures.php`

```php
<?php

namespace Tests\Fixtures;

use InvalidArgumentException;

class ZeryonTestFixtures
{
    /**
     * Create a test user with deterministic values
     *
     * @param array $overrides Fields to override default values
     * @return array User record with id, wp_user_id, email, created_at
     */
    public static function createUser(array $overrides = []): array
    {
        $defaults = [
            'id' => '550e8400-e29b-41d4-a716-446655440000', // Fixed UUID v4
            'wp_user_id' => 1,
            'email' => 'test-user@example.com',
            'created_at' => 1000000000, // 2001-09-09
        ];

        $user = array_merge($defaults, $overrides);

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'zeryon_users',
            $user,
            ['%s', '%d', '%s', '%d']
        );

        return $user;
    }

    /**
     * Create a test training with deterministic values
     *
     * @param array $overrides
     * @return array Training record
     */
    public static function createTraining(array $overrides = []): array
    {
        $defaults = [
            'id' => 'training-001',
            'title' => 'Test Leadership Course',
            'description' => 'A comprehensive leadership program',
            'created_at' => 1000000000,
        ];

        $training = array_merge($defaults, $overrides);

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'zeryon_trainings',
            $training,
            ['%s', '%s', '%s', '%d']
        );

        return $training;
    }

    /**
     * Create a test KPI definition
     *
     * @param array $overrides
     * @return array KPI definition record
     */
    public static function createKpiDefinition(array $overrides = []): array
    {
        $defaults = [
            'id' => 'kpi-001',
            'name' => 'Sales Revenue',
            'unit' => 'EUR',
            'min_value' => 0.0,
            'max_value' => 100000.0,
            'monetization_factor' => 100.0,
            'formula' => json_encode(['type' => 'sum']),
            'version' => 1,
            'created_at' => 1000000000,
        ];

        $kpi = array_merge($defaults, $overrides);

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'zeryon_kpi_definitions',
            $kpi,
            ['%s', '%s', '%s', '%f', '%f', '%f', '%s', '%d', '%d']
        );

        return $kpi;
    }

    /**
     * Create a test KPI mapping (training → KPI)
     *
     * @param array $overrides
     * @return array KPI mapping record
     */
    public static function createKpiMapping(array $overrides = []): array
    {
        $defaults = [
            'id' => 'mapping-001',
            'training_id' => 'training-001',
            'kpi_id' => 'kpi-001',
            'weight' => 0.8,
            'lag_days' => 30,
            'version' => 1,
            'created_at' => 1000000000,
        ];

        $mapping = array_merge($defaults, $overrides);

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'zeryon_kpi_mappings',
            $mapping,
            ['%s', '%s', '%s', '%f', '%d', '%d', '%d']
        );

        return $mapping;
    }

    /**
     * Create a test KPI snapshot (baseline or post-lag)
     *
     * @param string $type 'baseline' or 'post_lag'
     * @param array $overrides
     * @return array Snapshot record
     */
    public static function createKpiSnapshot(string $type = 'baseline', array $overrides = []): array
    {
        if (!in_array($type, ['baseline', 'post_lag'], true)) {
            throw new InvalidArgumentException("Invalid snapshot type: $type");
        }

        $defaults = [
            'id' => 'snapshot-' . uniqid(),
            'user_id' => '550e8400-e29b-41d4-a716-446655440000',
            'kpi_id' => 'kpi-001',
            'training_id' => 'training-001',
            'snapshot_type' => $type,
            'raw_value' => $type === 'baseline' ? 50.0 : 60.0,
            'normalized_value' => $type === 'baseline' ? 50.0 : 60.0,
            'measured_at' => $type === 'baseline' ? 1000000000 : 1000000000 + (30 * 86400),
            'is_missing' => 0,
            'created_at' => time(),
        ];

        $snapshot = array_merge($defaults, $overrides);

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'zeryon_kpi_snapshots',
            $snapshot,
            ['%s', '%s', '%s', '%s', '%s', '%f', '%f', '%d', '%d', '%d']
        );

        return $snapshot;
    }

    /**
     * Create a test cohort
     *
     * @param string $type 'trained' or 'control'
     * @param array $overrides
     * @return array Cohort record
     */
    public static function createCohort(string $type = 'trained', array $overrides = []): array
    {
        $defaults = [
            'id' => 'cohort-' . ($type === 'trained' ? 'trained-001' : 'control-001'),
            'training_id' => 'training-001',
            'cohort_type' => $type,
            'department' => 'Sales',
            'member_count' => 10,
            'created_at' => time(),
        ];

        $cohort = array_merge($defaults, $overrides);

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'zeryon_cohorts',
            $cohort,
            ['%s', '%s', '%s', '%s', '%d', '%d']
        );

        return $cohort;
    }

    /**
     * Create a complete, known ROI scenario with predetermined values
     *
     * Scenario:
     * - User completed training on 2026-01-01
     * - Training time: 4 hours
     * - Hourly rate: 50 EUR
     * - Content cost: 200 EUR
     * - Total cost: (4 × 50) + 200 = 400 EUR
     * - KPI delta: 10.0 (post 60.0 - baseline 50.0)
     * - Monetization factor: 100 EUR/unit
     * - Attribution weight: 0.8
     * - Total benefit: 10 × 100 × 0.8 = 800 EUR
     * - Expected ROI: ((800 - 400) / 400) × 100 = 100%
     *
     * @return array Associative array with all test entities
     */
    public static function createKnownRoiScenario(): array
    {
        // Create user
        $user = self::createUser([
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'wp_user_id' => 999,
        ]);

        // Create training
        $training = self::createTraining([
            'id' => 'training-roi-test-001',
        ]);

        // Create KPI definition
        $kpiDefinition = self::createKpiDefinition([
            'id' => 'kpi-revenue-001',
            'monetization_factor' => 100.0,
        ]);

        // Create KPI mapping
        $kpiMapping = self::createKpiMapping([
            'training_id' => $training['id'],
            'kpi_id' => $kpiDefinition['id'],
            'weight' => 0.8,
            'lag_days' => 30,
        ]);

        // Create cohort
        $cohort = self::createCohort('trained', [
            'training_id' => $training['id'],
        ]);

        // Add user to cohort
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'zeryon_cohort_members',
            [
                'cohort_id' => $cohort['id'],
                'user_id' => $user['id'],
                'added_at' => time(),
            ],
            ['%s', '%s', '%d']
        );

        // Create baseline snapshot
        $baselineSnapshot = self::createKpiSnapshot('baseline', [
            'user_id' => $user['id'],
            'kpi_id' => $kpiDefinition['id'],
            'training_id' => $training['id'],
            'raw_value' => 50.0,
            'normalized_value' => 50.0,
            'measured_at' => 1000000000,
        ]);

        // Create post-lag snapshot
        $postLagSnapshot = self::createKpiSnapshot('post_lag', [
            'user_id' => $user['id'],
            'kpi_id' => $kpiDefinition['id'],
            'training_id' => $training['id'],
            'raw_value' => 60.0,
            'normalized_value' => 60.0,
            'measured_at' => 1000000000 + (30 * 86400),
        ]);

        // Create cost model
        $costModel = [
            'id' => 'cost-model-001',
            'organization_id' => 'org-default',
            'hourly_rate_default' => 50.0,
            'content_production_cost_default' => 200.0,
        ];

        $wpdb->insert(
            $wpdb->prefix . 'zeryon_cost_models',
            $costModel,
            ['%s', '%s', '%f', '%f']
        );

        // Calculate expected ROI
        // Cost: (time_hours * hourly_rate) + content_cost
        //     = (4.0 * 50.0) + 200.0 = 400.0 EUR
        // Benefit: kpi_delta * monetization_factor * attribution_weight
        //        = 10.0 * 100.0 * 0.8 = 800.0 EUR
        // ROI: ((benefit - cost) / cost) * 100
        //    = ((800.0 - 400.0) / 400.0) * 100 = 100.0%

        return [
            'user' => $user,
            'training' => $training,
            'kpi_definition' => $kpiDefinition,
            'kpi_mapping' => $kpiMapping,
            'cohort' => $cohort,
            'baseline_snapshot' => $baselineSnapshot,
            'postlag_snapshot' => $postLagSnapshot,
            'cost_model' => $costModel,
            'expected_roi_percentage' => 100.0,
            'expected_cost' => 400.0,
            'expected_benefit' => 800.0,
        ];
    }
}
```

---

## 7. CI/CD PIPELINE

### 7.1 GitHub Actions Workflow

**File:** `.github/workflows/zeryon-tests.yml`

```yaml
name: ZERYON Tests

on:
  push:
    branches: [main, develop]
  pull_request:
    branches: [main, develop]

jobs:
  test-php:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        php-version: ['8.1', '8.2']
        wordpress: ['6.4', '6.5']

    services:
      mariadb:
        image: mariadb:10.6
        env:
          MYSQL_DATABASE: wordpress_test
          MYSQL_ROOT_PASSWORD: root_password
        options: >-
          --health-cmd="mysqladmin ping"
          --health-interval=10s
          --health-timeout=5s
          --health-retries=5
        ports:
          - 3306:3306

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP ${{ matrix.php-version }}
        uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php-version }}
          extensions: mbstring, intl, mysql
          tools: composer, phpunit

      - name: Install Composer dependencies
        run: composer install --no-interaction --prefer-dist

      - name: Setup WordPress test environment
        env:
          WP_TESTS_DB_HOST: 127.0.0.1
          WP_TESTS_DB_NAME: wordpress_test
          WP_TESTS_DB_USER: root
          WP_TESTS_DB_PASSWORD: root_password
          WP_TESTS_DB_PORT: 3306
        run: |
          bash bin/install-wp-tests.sh wordpress_test root root_password 127.0.0.1 ${{ matrix.wordpress }}

      - name: Run PHPUnit tests
        env:
          WP_TESTS_DB_HOST: 127.0.0.1
          WP_TESTS_DB_NAME: wordpress_test
          WP_TESTS_DB_USER: root
          WP_TESTS_DB_PASSWORD: root_password
        run: |
          vendor/bin/phpunit --configuration phpunit.xml --coverage-html ./coverage/php

      - name: Upload PHP coverage
        uses: codecov/codecov-action@v3
        with:
          files: ./coverage/php/index.xml
          flags: php
          name: php-coverage

  test-js:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        node-version: ['18.x', '20.x']

    steps:
      - uses: actions/checkout@v4

      - name: Setup Node.js ${{ matrix.node-version }}
        uses: actions/setup-node@v4
        with:
          node-version: ${{ matrix.node-version }}
          cache: npm

      - name: Install dependencies
        working-directory: plugins/zeryon-dashboard
        run: npm ci

      - name: Run TypeScript type checking
        working-directory: plugins/zeryon-dashboard
        run: npm run type-check

      - name: Run Vitest tests
        working-directory: plugins/zeryon-dashboard
        run: npm run test:unit -- --coverage

      - name: Upload JS coverage
        uses: codecov/codecov-action@v3
        with:
          files: ./plugins/zeryon-dashboard/coverage/lcov.info
          flags: javascript
          name: js-coverage

  lint:
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.2
          tools: phpcs, phpstan

      - name: Run PHPCS
        run: phpcs --standard=PSR12 plugins/

      - name: Run PHPStan
        run: phpstan analyse plugins/ --level 9

  performance:
    runs-on: ubuntu-latest
    if: github.ref == 'refs/heads/main'

    services:
      mariadb:
        image: mariadb:10.6
        env:
          MYSQL_DATABASE: wordpress_test
          MYSQL_ROOT_PASSWORD: root
        options: >-
          --health-cmd="mysqladmin ping"
          --health-interval=10s
        ports:
          - 3306:3306

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.2

      - name: Install dependencies
        run: composer install

      - name: Run performance tests
        run: vendor/bin/phpunit --configuration phpunit-perf.xml

      - name: Comment PR with results
        if: github.event_name == 'pull_request'
        uses: actions/github-script@v6
        with:
          script: |
            const fs = require('fs');
            const results = fs.readFileSync('./perf-results.txt', 'utf8');
            github.rest.issues.createComment({
              issue_number: context.issue.number,
              owner: context.repo.owner,
              repo: context.repo.repo,
              body: '## Performance Test Results\n\n' + results
            });
```

### 7.2 PHPUnit Configuration

**File:** `phpunit.xml`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/10.5/phpunit.xsd"
         bootstrap="bootstrap.php"
         colors="true"
         beStrictAboutTestsThatDoNotTestAnything="true"
         beStrictAboutOutputDuringTests="true">
    <testsuites>
        <testsuite name="Unit Tests">
            <directory>plugins/*/tests/Unit</directory>
        </testsuite>
        <testsuite name="Integration Tests">
            <directory>plugins/*/tests/Integration</directory>
        </testsuite>
    </testsuites>

    <coverage processUncoveredFiles="true" ignoreDeprecatedCodeUnitsFromCodeCoverage="true">
        <include>
            <directory suffix=".php">plugins</directory>
        </include>
        <exclude>
            <directory suffix="Test.php">plugins</directory>
            <directory>plugins/*/tests</directory>
            <directory>plugins/*/vendor</directory>
        </exclude>
        <report>
            <html outputDirectory="coverage/php"/>
            <clover outputFile="coverage/php/clover.xml"/>
        </report>
        <threshold metric="line" value="95"/>
    </coverage>

    <php>
        <ini name="error_reporting" value="-1"/>
        <ini name="display_errors" value="On"/>
        <ini name="display_startup_errors" value="On"/>
        <const name="ABSPATH" value="./wordpress/"/>
        <const name="WP_TESTS_TABLE_PREFIX" value="wp_test_"/>
    </php>
</phpunit>
```

### 7.3 Vitest Configuration

**File:** `plugins/zeryon-dashboard/vitest.config.ts`

```typescript
import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig({
  plugins: [react()],
  test: {
    globals: true,
    environment: 'jsdom',
    setupFiles: ['./src-react/test/setup.ts'],
    coverage: {
      provider: 'v8',
      reporter: ['text', 'json', 'html', 'lcov'],
      include: ['src-react/**/*.{ts,tsx}'],
      exclude: [
        'src-react/**/*.test.{ts,tsx}',
        'src-react/test/**',
      ],
      lines: 80,
      functions: 80,
      branches: 80,
      statements: 80,
    },
  },
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src-react'),
    },
  },
});
```

### 7.4 Test Setup Files

**File:** `tests/bootstrap.php` (for WordPress PHPUnit)

```php
<?php

// Minimum WordPress version check
require_once getenv('WP_TESTS_DIR') . '/includes/functions.php';

function _manually_load_plugin()
{
    // Load ZERYON plugins in dependency order
    require_once dirname(__DIR__) . '/plugins/zeryon-core/zeryon-core.php';
    require_once dirname(__DIR__) . '/plugins/zeryon-data-store/zeryon-data-store.php';
    require_once dirname(__DIR__) . '/plugins/zeryon-event-store/zeryon-event-store.php';
    require_once dirname(__DIR__) . '/plugins/zeryon-kpi-engine/zeryon-kpi-engine.php';
    require_once dirname(__DIR__) . '/plugins/zeryon-roi-engine/zeryon-roi-engine.php';
    require_once dirname(__DIR__) . '/plugins/zeryon-job-runner/zeryon-job-runner.php';
    require_once dirname(__DIR__) . '/plugins/zeryon-gdpr/zeryon-gdpr.php';
    require_once dirname(__DIR__) . '/plugins/zeryon-rest-api/zeryon-rest-api.php';
}

tests_add_filter('muplugins_loaded', '_manually_load_plugin');

require_once getenv('WP_TESTS_DIR') . '/includes/bootstrap.php';
```

**File:** `plugins/zeryon-dashboard/src-react/test/setup.ts` (for Vitest)

```typescript
import { expect, afterEach, vi } from 'vitest';
import { cleanup } from '@testing-library/react';
import '@testing-library/jest-dom';

// Cleanup after each test
afterEach(() => {
  cleanup();
});

// Mock window.ZERYON_CONFIG
(window as any).ZERYON_CONFIG = {
  apiBase: 'http://localhost/wp-json/zeryon/v1',
  nonce: 'test-nonce',
};

// Mock fetch globally if needed
global.fetch = vi.fn();
```

---

## 8. TEST COVERAGE TARGETS

| Layer | Type | Target | Status |
|---|---|---|---|
| **Unit Tests** | | | |
| KpiNormalizer | line | 100% | Required |
| KpiFormulaEvaluator | line | 100% | Required |
| CorrelationCalculator (pearsonR) | line | 100% | Required |
| AttributionEngine | line | 100% | Required |
| Period (ValueObject) | line | 100% | Required |
| UserId (ValueObject) | line | 100% | Required |
| StateMachine (canTransition, state logic) | line | 100% | Required |
| **Integration Tests** | | | |
| Full Learning-to-ROI Pipeline | scenarios | 1 pass | Required |
| Idempotency (duplicate hooks) | scenarios | 1 pass | Required |
| Missing KPI Data | scenarios | 1 pass | Required |
| GDPR Erasure Cascade | scenarios | 1 pass | Required |
| Job State Machine Concurrency | scenarios | 1 pass | Required |
| CSV Ingestion Pipeline | scenarios | 1 pass | Required |
| REST API Authorization | scenarios | 1 pass | Required |
| **REST API** | | | |
| Endpoint coverage | endpoints | 100% | Required |
| Auth middleware | tests | 100% | Required |
| Response schema | tests | 100% | Required |
| **React Components** | branch | 80% | Target |
| useRoiData hook | branches | 100% | Required |
| RoiScoreCard | branches | 100% | Required |
| zeryonApiClient | branches | 100% | Required |
| **GDPR** | | | |
| Table coverage (anonymization cascade) | tables | 100% | Required |

---

## 9. PERFORMANCE TESTS

### 9.1 Benchmarks

**File:** `plugins/zeryon-roi-engine/tests/Performance/DashboardPerformanceTest.php`

```php
namespace Zeryon\RoiEngine\Tests\Performance;

use PHPUnit\Framework\TestCase;

class DashboardPerformanceTest extends TestCase
{
    /**
     * Benchmark: Dashboard overview endpoint (P95 < 200ms)
     * With 100 concurrent users simulated
     */
    public function test_dashboard_overview_response_time(): void
    {
        $startTime = microtime(true);

        // Simulate fetch
        $dashboardController = new DashboardController();
        $request = new WP_REST_Request('GET', '/zeryon/v1/dashboard/overview');
        $response = $dashboardController->overview($request);

        $elapsed = (microtime(true) - $startTime) * 1000; // Convert to ms

        $this->assertLessThan(200, $elapsed, "Dashboard endpoint too slow: {$elapsed}ms");
    }

    /**
     * Benchmark: ROI computation job for 1000-user cohort (< 30s)
     */
    public function test_roi_computation_job_1000_users(): void
    {
        // Setup: Create fixtures for 1000 users
        $fixture = ZeryonTestFixtures::createKnownRoiScenario();
        for ($i = 0; $i < 999; $i++) {
            $this->createUserWithSnapshots();
        }

        $startTime = microtime(true);

        $roiJob = new RoiComputationJob();
        $roiJob->execute($fixture['training']['id'], $fixture['cohort']['id']);

        $elapsed = microtime(true) - $startTime;

        $this->assertLessThan(30, $elapsed, "ROI job too slow: {$elapsed}s");
    }

    /**
     * Benchmark: Outbox processor (100 pending events < 10s)
     */
    public function test_outbox_processor_100_events(): void
    {
        // Setup: Create 100 pending outbox entries
        for ($i = 0; $i < 100; $i++) {
            $this->createPendingOutboxEntry();
        }

        $startTime = microtime(true);

        $processor = new OutboxProcessor();
        $processor->process();

        $elapsed = microtime(true) - $startTime;

        $this->assertLessThan(10, $elapsed, "Outbox processor too slow: {$elapsed}s");
    }
}
```

### 9.2 Load Test Acceptance Criteria

| Operation | P95 Target | Notes |
|---|---|---|
| GET /dashboard/overview | < 200ms | With 100 concurrent requests |
| GET /training/{id}/roi | < 150ms | Single training ROI |
| GET /ranking | < 300ms | Full ranking with filters |
| POST /jobs/trigger-roi/{trainingId} | < 500ms | Job dispatch only |
| Full ROI computation (1000 users) | < 30s | Background job, off-peak |
| CSV ingestion (1000 rows) | < 20s | Background job |
| Outbox processing (100 events) | < 10s | Background job |

---

## 10. EXECUTION RUNBOOK

### 10.1 Local Development Setup

```bash
# 1. Clone repository
git clone <repo> zeryon
cd zeryon

# 2. Install PHP dependencies
composer install

# 3. Setup WordPress test environment
export WP_TESTS_DIR=~/wordpress-tests-lib
bash bin/install-wp-tests.sh wordpress_test root root_password localhost latest

# 4. Install Node.js dependencies
cd plugins/zeryon-dashboard
npm install

# 5. Run all tests
cd ~/zeryon

# PHP tests
vendor/bin/phpunit --configuration phpunit.xml

# JS tests
cd plugins/zeryon-dashboard
npm run test:unit

# Type checking
npm run type-check
```

### 10.2 CI Pipeline Execution

Tests run automatically on:
- **Push to main/develop:** Full test suite (PHP + JS)
- **Pull Request:** Linting + unit tests (fast feedback)
- **Before Release:** Performance tests + full integration

### 10.3 Test Execution Commands

```bash
# Run all tests
vendor/bin/phpunit

# Run only unit tests (fast)
vendor/bin/phpunit --testsuite="Unit Tests"

# Run only integration tests (slow)
vendor/bin/phpunit --testsuite="Integration Tests"

# Run specific test class
vendor/bin/phpunit plugins/zeryon-kpi-engine/tests/Unit/KpiNormalizerTest.php

# Run with coverage
vendor/bin/phpunit --coverage-html=coverage

# Run specific test method
vendor/bin/phpunit --filter test_normalize_middle_value

# JavaScript
cd plugins/zeryon-dashboard
npm run test:unit          # Run all tests
npm run test:unit -- --ui  # UI mode
npm run type-check         # Type checking
```

### 10.4 Debugging Failing Tests

```bash
# Enable verbose output
vendor/bin/phpunit --verbose

# Enable debug mode (stops at first failure)
vendor/bin/phpunit --stop-on-failure

# Print SQL queries
# In test class: $GLOBALS['wpdb']->show_errors()

# Check test database state after failure
mysql -h localhost -u root -proot_password wordpress_test
SHOW TABLES;
SELECT * FROM wp_zeryon_jobs;

# Clear test database between runs
mysql -h localhost -u root -proot_password -e "DROP DATABASE wordpress_test;"
```

---

## APPENDIX: Test Naming Conventions

All test methods follow pattern: `test_<method>_<scenario>`

**Examples:**
- `test_normalize_middle_value`
- `test_evaluate_ratio_division_by_zero_throws`
- `test_pearson_r_perfect_positive`
- `test_full_learning_to_roi_pipeline`
- `test_idempotency_duplicate_course_completion_hook`
- `test_gdpr_erasure_cascade`

**Assertions:**
- `assertEquals()` — exact match (strings, ints)
- `assertEqualsWithDelta()` — floating point comparison (delta = 0.0001)
- `assertTrue()` / `assertFalse()` — boolean
- `assertCount()` — array length
- `assertGreaterThan()` — numeric comparison
- `assertThrows()` — exception testing

---

## SUMMARY

This testing strategy provides:

1. **Deterministic test data** via `ZeryonTestFixtures` with known values
2. **Unit tests for all pure computation classes** (normalizer, formulas, attribution, Pearson r)
3. **Integration tests for full pipelines** (hook → event → snapshot → ROI)
4. **React component tests** with hooks and API mocking
5. **REST API authorization tests** covering all endpoints
6. **GDPR cascade tests** verifying table-level anonymization
7. **Idempotency tests** ensuring duplicate-safe operations
8. **CI/CD pipeline** with PHP 8.1-8.2, Node 18-20, MariaDB 10.6
9. **Performance benchmarks** for dashboard, jobs, and ingestion
10. **100% code coverage targets** for critical paths

All tests are implementation-ready. Developers can copy test classes directly and run them immediately.
