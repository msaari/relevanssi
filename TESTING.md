# Testing Relevanssi Free

Start Docker Desktop on Windows or macOS, or Docker Engine with Compose on Linux. Run these commands from the Free repository root. The first build downloads the dependencies. Each run uses containers and a disposable database managed by Compose.

| What to run | Windows PowerShell | macOS or Linux |
| --- | --- | --- |
| Full suite | `.\test.ps1` | `sh ./test.sh` |
| PHP unit tests without WordPress or a database | `.\test.ps1 unit` | `sh ./test.sh unit` |
| Single-site WordPress tests | `.\test.ps1 single` | `sh ./test.sh single` |
| Minimum PHP and WordPress versions | `.\test.ps1 minimum` | `sh ./test.sh minimum` |
| Supported test profiles and options | `.\test.ps1 --help` | `sh ./test.sh --help` |

Run the historical Free database upgrade check with `.\test.ps1 upgrade`. Filter a single-site run with `.\test.ps1 single IndexingTest::test_comments`. Use `.\test.ps1 php-matrix` to run the PHP compatibility profiles or `.\test.ps1 benchmark 1000` to measure search and indexing against a synthetic corpus. The same arguments work with `sh ./test.sh`.

GitHub Actions runs the current and minimum profiles on pull requests and pushes to `master`. Run the **Tests** workflow manually for the full matrix.

Full logs and JUnit reports go in `.test-results/`. Use `-v` for individual test results or `--build-log` for Docker build output. Run `docker compose down` when you finish. For concurrent runs, use distinct `COMPOSE_PROJECT_NAME` and `TEST_RESULTS_DIR` values.

Put database-free PHP tests in `tests/unit/` and WordPress tests in `tests/`. Name each test file `test-*.php`. When porting tests from Premium, use the public Free code and Free fixtures.

The Free Git checkout owns these development files. The Premium release script builds the installable Free ZIP from plugin runtime files, so retain the test harness and workflow when refreshing Free source from Premium.
