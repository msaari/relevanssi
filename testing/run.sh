#!/bin/sh
set -eu

run_phpunit() {
    name=$1
    shift
    report="/results/$name.xml"
    log="/results/$name.log"
    printf '\nRunning PHP %s tests...\n' "$name"
    rm -f "$report" "$log"
    if [ "$name" != unit ] && ! php testing/reset-database.php >"$log" 2>&1; then
        cat "$log" >&2
        return 1
    fi
    set -- "$@" --log-junit "$report" --verbose --colors=never
    if [ -n "${TEST_FILTER:-}" ]; then set -- "$@" --filter "$TEST_FILTER"; fi
    if [ -n "${TEST_GROUP:-}" ]; then set -- "$@" --group "$TEST_GROUP"; fi
    if [ -n "${TEST_SEED:-}" ]; then
        if ! php /opt/phpunit.phar --help | grep -q -- '--random-order-seed'; then
            echo 'This PHPUnit version does not support seeded order.' >&2
            return 1
        fi
        set -- "$@" --order-by=random --random-order-seed "$TEST_SEED"
    fi
    if [ "${TEST_COVERAGE:-0}" = 1 ]; then
        if ! php --ri xdebug >/dev/null 2>&1; then
            echo 'HTML coverage requires a configuration with Xdebug, such as the default one.' >&2
            return 1
        fi
        export XDEBUG_MODE=coverage
        set -- "$@" --coverage-html "/results/coverage/$name"
    fi

    phpunit_status=0
    php /opt/phpunit.phar "$@" >>"$log" 2>&1 || phpunit_status=$?
    if [ -z "${wordpress_stack_reported:-}" ] && grep -q '^WordPress:' "$log"; then
        grep -E '^(Database|WordPress):' "$log"
        wordpress_stack_reported=1
    fi
    report_status=0
    case_option=
    if [ "${TEST_VERBOSE:-0}" = 1 ]; then case_option=--cases; fi
    php testing/check-report.php "$report" "$name" "$phpunit_status" "$case_option" || report_status=$?
    # A missing diagnostic in the report requires the original output.
    if [ "$report_status" -eq 2 ]; then
        cat "$log" >&2
    else
        grep -E '^(Random Seed|Benchmark):' "$log" || true

    fi
    return "$report_status"
}

run_wordpress() {
    run_phpunit single -c "testing/phpunit-single-$config_version.xml" "$@"
}

run_upgrade() {
    run_phpunit upgrade -c "testing/phpunit-single-$config_version.xml" testing/upgrade/DatabaseUpgradeTest.php "$@"
}

run_benchmark() {
    size=${1:-1000}
    case "$size" in
        1000|10000|100000) ;;
        *) echo 'Benchmark size must be 1000, 10000, or 100000 documents.' >&2; return 2 ;;
esac
    if [ "$#" -gt 1 ]; then
        echo 'The benchmark accepts one optional document count.' >&2
        return 2
    fi

    export RELEVANSSI_BENCHMARK_DOCUMENTS="$size"
    rm -f "/results/search-benchmark-$size.json"
    run_phpunit benchmark -c "testing/phpunit-single-$config_version.xml" testing/benchmarks/SearchBenchmarkTest.php
}

run_unit() {
    php testing/test-report.php && run_phpunit unit -c "testing/phpunit-unit-$config_version.xml" "$@"
}

case "${1:-}" in
    -h|--help)
        cat <<'HELP'
Run Relevanssi tests from the Free checkout

  docker compose run --rm --build test
  docker compose run --rm --build test single --filter IndexingTest::test_comments
  docker compose run --rm --build --no-deps unit
  docker compose run --rm --build test upgrade
  docker compose run --rm --build test benchmark 10000

Choose another stack with `docker compose --env-file testing/environments/<profile>.env ...`.
Set TEST_VERBOSE=1 to show individual test results. Full logs are saved to .test-results/.
HELP
        exit 0
        ;;
    -*) set -- unit "$@" ;;
esac

suite=${1:-all}
if [ "$#" -gt 0 ]; then shift; fi
phpunit_version=$(php /opt/phpunit.phar --version)
printf 'PHP %s | %s\n' "$(php -r 'echo PHP_VERSION;')" "$phpunit_version"
case "$phpunit_version" in
    "PHPUnit 9."*) config_version=9 ;;
    "PHPUnit 6."*|"PHPUnit 7."*) config_version=6 ;;
    *) echo "Unsupported PHPUnit version: $phpunit_version" >&2; exit 1 ;;
esac

status=0
case "$suite" in
    unit) run_unit "$@" || status=1 ;;
    single) run_wordpress "$@" || status=1 ;;
    upgrade) run_upgrade "$@" || status=1 ;;
    benchmark) run_benchmark "$@" || status=1 ;;
    all)
        run_unit || status=1
        run_wordpress || status=1
        run_upgrade || status=1
        ;;
    *) echo "Unknown test suite: $suite. Use --help to see the choices." >&2; exit 1 ;;
esac

if [ "$status" -eq 0 ]; then
    printf '\nRun complete. Reports and full logs are in .test-results/ by default.\n'
else
    printf '\nRun failed. Reports and full logs are in .test-results/ by default.\n' >&2
fi
exit "$status"
