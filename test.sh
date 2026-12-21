#!/bin/sh
set -eu

cd "$(dirname "$0")"
progress=quiet
while :; do
    case "${1:-}" in
        -v|--verbose) export TEST_VERBOSE=1 ;;
        --build-log) progress=plain ;;
        *) break ;;
    esac
    shift
done
case "${1:-}" in
    -h|--help)
        printf 'Usage: sh ./test.sh [-v|--verbose] [--build-log] [profile] [suite] [test name, PHPUnit options, or benchmark size]\n'
        printf 'Profiles: current'
        for path in testing/environments/*.env; do
            name=${path##*/}
            printf ', %s' "${name%.env}"
        done
        printf '\nUse php-matrix in place of a profile to run the PHP compatibility matrix.'
        printf '\nSuites:   all, unit, single, upgrade, benchmark\n'
        cat <<'HELP'

  sh ./test.sh
  sh ./test.sh -v unit
  sh ./test.sh php82
  sh ./test.sh php-matrix unit
  sh ./test.sh single IndexingTest::test_comments
  sh ./test.sh benchmark 10000
HELP
        exit 0
        ;;
esac

if [ "${1:-}" = php-matrix ]; then
    shift
    case "${1:-all}" in
        all|unit|single|upgrade) ;;
        *) echo 'Use all, unit, single, or upgrade with php-matrix.' >&2; exit 2 ;;
    esac
    results_root=${TEST_RESULTS_DIR:-./.test-results}
    failed=
    run_profile() {
        if [ "$progress" = plain ]; then set -- --build-log "$@"; fi
        TEST_RESULTS_DIR="$results_root/$target" sh ./test.sh "$@" </dev/null
    }
    while IFS= read -r target; do
        run_profile "$target" "$@" || failed="${failed:+$failed, }$target"
    done < testing/php-profiles.txt
    if [ -n "$failed" ]; then
        printf 'FAIL PHP matrix | %s\n' "$failed"
        exit 1
    fi
    printf 'PASS PHP matrix | Reports in %s\n' "$results_root"
    exit 0
fi

profile=current
case "${1:-}" in
    current) shift ;;
    ''|*[!a-z0-9-]*) ;;
    *)
        if [ -f "testing/environments/$1.env" ]; then
            profile=$1
            shift
        fi
        ;;
esac
suite=${1:-all}
if [ "$#" -gt 0 ]; then shift; fi

case "$suite" in
    all)
        if [ "$#" -gt 0 ]; then
            echo 'Choose unit, single, or upgrade to filter PHP tests.' >&2
            exit 2
        fi
        ;;
    unit|single|upgrade|benchmark) ;;
    *)
        printf "Unknown profile or suite '%s'. Run sh ./test.sh --help.\n" "$suite" >&2
        exit 2
        ;;
esac
if [ "$suite" != benchmark ]; then
    case "${1:-}" in
        ''|-*) ;;
        *) set -- --filter "$@" ;;
    esac
fi
if ! command -v docker >/dev/null 2>&1; then
    echo 'Docker was not found. Install and start Docker with the Compose plugin.' >&2
    exit 1
fi

case "$suite" in
    all) set -- test "$@" ;;
    unit) set -- --no-deps unit "$@" ;;
    *) set -- test "$suite" "$@" ;;
esac
set -- run -T --interactive=false --rm --build "$@"
if [ "$profile" != current ]; then
    set -- --env-file "testing/environments/$profile.env" "$@"
fi
printf 'Relevanssi tests | %s | %s\n' "$profile" "$suite"
exec docker compose --ansi never --progress "$progress" "$@"
