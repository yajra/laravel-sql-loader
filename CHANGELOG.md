## [1.11.1](https://github.com/yajra/laravel-sql-loader/compare/v1.11.0...v1.11.1) (2026-12-26)


### Bug Fixes

* correct log path, wildcard headers and password handling ([2ff72e3](https://github.com/yajra/laravel-sql-loader/commit/2ff72e3638733f2950276fbd8b7761ece0f05dc9)), closes [#26](https://github.com/yajra/laravel-sql-loader/issues/26)
* escape backslashes in passwords and paths ([7712ac7](https://github.com/yajra/laravel-sql-loader/commit/7712ac777d8a56ba470044807017698e5b8fb205))
* keep data files when a load is not successful ([9e3dd5a](https://github.com/yajra/laravel-sql-loader/commit/9e3dd5a52b9b31fb8b405b6fdee7b7c6cb4af79a))
* stop Mode::INSERT from truncating the table ([a3a161f](https://github.com/yajra/laravel-sql-loader/commit/a3a161f703c1fcc39a05424546fadfa968f7a55c))

# [1.11.0](https://github.com/yajra/laravel-sql-loader/compare/v1.10.0...v1.11.0) (2026-12-26)


### Features

* add Laravel 13 support ([119c399](https://github.com/yajra/laravel-sql-loader/commit/119c399a9c56272d889f57a97a59e31b1c843810))

# [1.10.0](https://github.com/yajra/laravel-sql-loader/compare/v1.9.0...v1.10.0) (2026-05-05)


### Bug Fixes

* **cs:** [ci-review] pint :bug: ([c5f1263](https://github.com/yajra/laravel-sql-loader/commit/c5f12638904b6994fa1aa7d9b87bf4084c6a1a3f))


### Features

* add CHARACTERSET support to SQLLoader control file ([be02e27](https://github.com/yajra/laravel-sql-loader/commit/be02e272f35dd53fc43d27ebcf59300fa77fec74))

# [1.9.0](https://github.com/yajra/laravel-sql-loader/compare/v1.8.1...v1.9.0) (2026-02-03)


### Bug Fixes

* **cs:** [ci-review] pint :bug: ([688dc6b](https://github.com/yajra/laravel-sql-loader/commit/688dc6bd247253666d270a059d5ba71b0997219d))
* make OCI8 installation script support all PHP versions ([f2cc59c](https://github.com/yajra/laravel-sql-loader/commit/f2cc59c724523b14e2106192a0af001570574e46))


### Features

* Laravel 12 ([8319ed7](https://github.com/yajra/laravel-sql-loader/commit/8319ed7d9cad9152a993d0d6cefc16eb3d58ae82))
* update orchestra/testbench to support Laravel 12 ([783ebf6](https://github.com/yajra/laravel-sql-loader/commit/783ebf6ba83c135bdff752ad79b3f5deae40a847))

# Laravel-SQL-Loader CHANGELOG

## [Unreleased]

## [v1.8.1](https://github.com/yajra/laravel-sql-loader/compare/v1.8.0...v1.8.1) - 2024-06-28

- fix: get column connection and table prefix #5
- Fix issue when connection uses table prefix 
- Fix issue where custom connection is not used when fetching the table columns

## [v1.8.0](https://github.com/yajra/laravel-sql-loader/compare/v1.7.1...v1.8.0) - 2024-06-20

- feat: add support for CSV Format Files #4

## [v1.7.1](https://github.com/yajra/laravel-sql-loader/compare/v1.7.0...v1.7.1) - 2024-06-04

- fix: Fix osFileProcClause #3
- fix: Sanitize headers #2
- test: Add test for osFileProcClause
- test: Add test for sanitize headers

## [v1.7.0](https://github.com/yajra/laravel-sql-loader/compare/v1.6.2...v1.7.0) - 2024-06-04

- feat: add support for constant columns when using withHeaders
- test: date format
- test: fix missing migration
- chore: bump deps

## [v1.6.2](https://github.com/yajra/laravel-sql-loader/compare/v1.6.1...v1.6.2) - 2024-06-02

- fix: default value for boolean

## [v1.6.1](https://github.com/yajra/laravel-sql-loader/compare/v1.6.0...v1.6.1) - 2024-06-02

- fix: withHeaders when using wildcard path

## [v1.6.0](https://github.com/yajra/laravel-sql-loader/compare/v1.5.0...v1.6.0) - 2024-06-02

- feat: add support for wildcard in file path
- feat: createColumnsFromHeaders api added

## [v1.5.0](https://github.com/yajra/laravel-sql-loader/compare/v1.4.0...v1.5.0) - 2024-06-02

- fix: build columns using the latest schema get columns builder
- feat: automatically detects filler columns
- tests: boolean fields

## [v1.4.0](https://github.com/yajra/laravel-sql-loader/compare/v1.3.1...v1.4.0) - 2024-06-02

- feat: add ability to set the database connection
- docs: withHeader and connection added

## [v1.3.1](https://github.com/yajra/laravel-sql-loader/compare/v1.3.0...v1.3.1) - 2024-06-01

- fix: set default CsvFile mode to `w`

## [v1.3.0](https://github.com/yajra/laravel-sql-loader/compare/v1.2.0...v1.3.0) - 2024-06-01

- feat: dynamically build columns based on csv file header and table schema
- feat: add support for default date formats
- fix: column issue when name is reserved word
- feat: set trailing nullcols as default behavior
- feat: add withHeader method to skip csv header
- fix: creating of CSV file when directory does not exist
- fix: headers appending the content of the array

## [v1.2.0](https://github.com/yajra/laravel-sql-loader/compare/v1.1.0...v1.2.0) - 2024-06-01

- feat: add csv file helper class

## [v1.1.0](https://github.com/yajra/laravel-sql-loader/compare/v1.0.1...v1.1.0) - 2024-05-31

- feat: add support for table when clause
- feat: add execution timeout option

## [v1.0.1](https://github.com/yajra/laravel-sql-loader/compare/v1.0.0...v1.0.1) - 2024-05-31

- fix: trailing with date format options #1

## [v1.0.0](https://github.com/yajra/laravel-sql-loader/compare/main...v1.0.0) - 2024-05-30

- First SQL Loader package release :rocket:
