# Changelog

All notable changes to this project are documented in this file.

## [Unreleased]

## [1.9.0]

### Added

- **SFTP: `-o ConnectTimeout=30`.** The ssh options passed via `sftp.args` now include a connect timeout, so an unreachable host
  that drops packets fails after 30 s instead of the ~2 min kernel TCP timeout.
- **`setStatsMode()` / `getStatsMode()` with `StatsModes`.** Adds `--mode=<restore-size|files-by-contents|raw-data|blobs-per-file>`
  directly after `stats` for local, Amazon S3 and SFTP repositories. Default `null` adds no option.
- **`setSftpKnownHostsPath()` / `getSftpKnownHostsPath()`.** Pins the SFTP host keys to a known_hosts file:
  ssh runs with `-o "UserKnownHostsFile=<path>" -o StrictHostKeyChecking=yes`, so an unknown or changed
  host key fails the connection. The path is validated like the private key path (no quotes, backslashes,
  control characters or leading `-`). Without it the ssh arguments are unchanged.
- **`MuckiRestic\Service\SshProbe`.** `scanHostKeys($host, $port, $timeout)` reads the host keys of a server via
  `ssh-keyscan` (known_hosts lines without comments, `ActionException` when none), `fingerprint($line)` returns the
  `SHA256:` fingerprint like `ssh-keygen -l`, and `testConnection(...)` opens the sftp subsystem with
  `BatchMode=yes`, `StrictHostKeyChecking=yes` and a pinned known_hosts file and returns an `SshProbeResult`
  (`isSuccess()`, `getMessage()`, `isHostKeyMismatch()`). No shell, no prompts, bounded by the timeout; messages never
  contain raw ssh output. Host and user are validated with the SFTP patterns of `Configuration`
  (`SFTP_HOST_PATTERN`, `SFTP_USERNAME_PATTERN` are now public).

## [1.8.0]

### Added

- **SFTP repositories (`RepositoryLocationTypes::SFTP`).** All `Backup`, `Manage` and
  `Restore` operations work against a repository on an SFTP server,
  `restic -r sftp:user@host:/srv/restic-repo`. Configure it with `setSftpHost()`,
  `setSftpUsername()` and `setSftpRepositoryPath()` (required), optionally `setSftpPort()`
  (switches to the URL form `sftp://user@host:port//path`) and `setSftpPrivateKeyPath()`
  (`ssh -i`). ssh always runs with `-o BatchMode=yes`, so a missing key or unknown host key
  fails instead of waiting for input, and with `-o ServerAliveInterval=60
  -o ServerAliveCountMax=240`, so the server does not close the connection while restic
  processes large amounts of unchanged data. Authentication is key based (key file, ssh-agent or
  `~/.ssh/config`); restic cannot pass a password to ssh, `setSftpPassword()` stays unused.
  Host and user name are validated strictly, since restic hands them to ssh as arguments.
  `createRepository(true, RepositoryLocationTypes::SFTP)` throws an `ActionException`, an
  existing remote repository is not deleted.
- New command classes `*Sftp` and `Commands::*_SFTP` cases, built from the local command lines
  via `MuckiRestic\Library\CommandLine\SftpRepository`.
- `InvalidConfigurationException::invalidValue()`.

### Fixed

- `Configuration::checkInputParametersByCommand()` no longer fails with an `Error` when no
  repository path was set.

## [1.7.0]

### Added

- **`Manage::findFiles()`.** Finds files and directories in all snapshots with
  `restic find --json`. Patterns are set with `setFindPatterns()` / `addFindPattern()`
  (required). Options: `setFindIgnoreCase()` (`--ignore-case`), `setFindOldest()` /
  `setFindNewest()` (`--oldest` / `--newest`), and the snapshot filters
  `setFindSnapshotIds()` (`--snapshot`), `setFindHosts()` (`--host`), `setFindTags()`
  (`--tag`) and `setFindSnapshotPaths()` (`--path`). Empty and option-like values throw an
  `InvalidConfigurationException`. `getResticResponse()` returns the new entity
  `MuckiRestic\Entity\Result\ResticResponse\FoundFiles` with `getSnapshots()`,
  `getMatches()`, `getMatchesBySnapshotId()`, `getPaths()`, `getTotalHits()`,
  `hasMatches()` and `toJson()` / `JsonSerializable`. Applies to the local and the Amazon S3
  variant.
- **`Manage::listSnapshotFiles()`.** Lists the files and directories of a snapshot with
  `restic ls --json`. The snapshot is selected with `setSnapshotId()` (id or `latest`),
  optionally limited with `setLsPaths()` / `addLsPath()` and `setLsRecursive()`
  (`--recursive`). `getResticResponse()` returns the new entity
  `MuckiRestic\Entity\Result\ResticResponse\SnapshotFiles` with `getSnapshot()`,
  `getNodes()`, `getFiles()`, `getDirectories()` and `toJson()` / `JsonSerializable` for a
  version-independent JSON document (`{"snapshot": {...}, "nodes": [...]}`). Applies to the
  local and the Amazon S3 variant.
- **`setExcludes()` / `addExclude()` / `getExcludes()`.** Exclude patterns for the
  backup command. Each pattern is passed as its own `--exclude=` argument, so it stays a
  single argv element. Empty patterns and patterns starting with a dash throw an
  `InvalidConfigurationException`. Defaults to an empty list, which keeps the existing
  behaviour. Applies to the local and the Amazon S3 variant.
- **`Manage::repairRepository()`.** Runs `restic repair index|packs|snapshots`, selected
  with `setRepairType()` and the new enum `MuckiRestic\Core\RepairTypes`. Options:
  `setRepairReadAllPacks()` (`--read-all-packs`, index), `setRepairPackIds()` (required for
  packs), `setRepairForget()` / `setRepairDryRun()` (`--forget` / `--dry-run`, snapshots,
  limited to `setSnapshotIds()` if set). Requires restic 0.16.0 or newer, older binaries
  throw an `InvalidConfigurationException`. Applies to the local and the Amazon S3 variant.
- Test binaries and integration tests for restic **0.18.1** (replaces 0.18.0), **0.19.1** and **0.20.0**.

### Removed

- **Support for restic 0.14 and 0.15.** The minimum supported restic version is now
  **0.16.0**. The test binaries `restic_0.14.0_linux_386` and `restic_0.15.2_linux_386`
  and their tests were removed, CI no longer runs against them.
- Test binary `restic_0.18.0_linux_386`. The 0.18 series is tested with 0.18.1 only.

## [1.6.1] - 2026-11-15
  - just an update trigger

## [1.6.0] - 2026-11-14

### Added

- **`setCheckReadData()` / `isCheckReadData()`.** Defaults to `true`, which keeps the
  existing behaviour: `check` runs with `--read-data`. With `false` the flag is omitted,
  so a repository can be verified structurally without reading all pack data, which is
  much faster on large repositories. Applies to the local and the Amazon S3 variant.
- **`setNoLock()` / `isNoLock()`.** Defaults to `false`. With `true`, `snapshots` is run
  with `--no-lock`, so snapshots of a repository can be listed without creating a lock
  file in it. Useful for repositories that are read-only or held by another process.
  Applies to the local and the Amazon S3 variant.

### Changed

- `Snapshot::getSummary()` returns `?Summary`, and the new `Snapshot::hasSummary()` tells
  whether the snapshot carries one. restic only writes a `summary` since 0.17, so
  snapshots of older repositories have none. Callers that relied on a non-null `Summary`
  must handle `null`.
- Fields that older restic versions leave out of the snapshot JSON (`hostname`, `parent`,
  `tree`, `username`, `uid`, `gid`, `program_version`, `paths`) no longer cause an
  `\Error` ("must not be accessed before initialization") when read. They default to an
  empty string, `paths` to an empty array. `id`, `short_id` and `time` remain required.

## [1.5.0] - 2026-09-17

### Security

- **Command injection in every restic call (critical).** Command lines were assembled
  as strings and passed to `Process::fromShellCommandline()`, which hands them to
  `/bin/sh -c` without escaping. Every value reaching a command — `repositoryPath`,
  `backupPath`, `restoreTarget`, `restoreItem`, `snapshotId`, `hostName`, `groupBy`,
  `tags` and `awsS3Endpoint` — could execute arbitrary shell commands. Commands are now
  built as argument lists and executed with `new Process()`, which calls `execve()`
  directly. No shell is involved.
- **Argument injection.** Option values are emitted as single `--flag=value` tokens and
  positional arguments are preceded by `--`. Configuration setters reject values
  starting with a dash.
- **Symlink traversal in `Helper::deleteDirectory()` (high).** The method resolved
  symlinks via `getRealPath()` and deleted their targets, so a symlink inside a
  repository directory could delete data outside it. Symlinks are now removed as links;
  their targets are never touched. A `realpath()` check refuses any path outside the
  base directory.

### Added

- **Configurable process timeouts.** `setProcessTimeout()` / `getProcessTimeout()` set the
  wall clock limit for a single restic process, `setProcessIdleTimeout()` /
  `getProcessIdleTimeout()` abort a process that produces no output for that long. Both
  accept an integer or a float, and `null` removes the limit. The idle timeout is off by
  default. The setting lives on the shared configuration base, so it applies to `Backup`,
  `Manage` and `Restore` alike.
- Both timeout setters reject `0` and negative values with an
  `InvalidConfigurationException`. Symfony reads a timeout of `0` as "no limit", and an
  integer field left empty in a configuration UI yields exactly `0` — without the check, a
  forgotten setting would silently produce a backup process that can never time out. Use
  `null` when that is what you mean.

### Changed

- **BREAKING** `CommandLineInterface::getCommandLine()` returns `list<string>` instead
  of `string`.
- **BREAKING** `Client::getProcess()` takes `list<string>` instead of `string`.
- **BREAKING** `Client::requestVersion()` takes `list<string>` instead of `string`.
- **BREAKING** `Configuration::getCommandStringByCommand()` is renamed to
  `getCommandArgumentsByCommand()` and returns `list<string>`.
- **BREAKING** Configuration setters (`repositoryPath`, `backupPath`, `binaryPath`,
  `tags` and others, 13 in total) now reject values starting with a dash and throw
  `InvalidConfigurationException`. A value a setter previously accepted silently can
  now throw at configuration time.
- **BREAKING** `ResultEntity::getCommandLine()` now returns the shell-escaped string
  produced by Symfony's `Process::getCommandLine()` for an array commandline (every
  token single-quoted), e.g. `'/usr/bin/restic' '--repo=/srv/repo' 'backup'` instead of
  `/usr/bin/restic --repo=/srv/repo backup`. Any consumer logging, displaying or
  re-parsing this string is affected.
- **BREAKING** `Client::createVersion()` throws `InvalidConfigurationException` instead of
  `\RuntimeException` when the output carries no version, and the message now names the
  binary and the output it could not read. A missing binary and a binary that is not
  restic used to produce the same `Not supported restic version` text; they are now
  distinct, and both are part of the library's own exception hierarchy.
- **A missing or unusable restic binary is now reported before anything is executed.**
  `Configuration::createProcess()` and `Client::requestVersion()` resolve the configured
  binary first — a value carrying a separator against the working directory, a bare name
  through `PATH` — and throw an `InvalidConfigurationException` naming the path when it
  cannot be found or is not executable. Previously the process was started regardless and
  failed as a `ProcessFailedException` with exit code 127, whose message carried no
  explanation on PHP versions where no shell is involved.
- **The default process timeout is now 3600 seconds, up from a hard-coded 1000.** A first
  backup, or a `prune` on a repository that has grown over time, regularly exceeds 16
  minutes; those runs were aborted with a `ProcessTimedOutException` and counted as
  failures. Anything that completed within the old limit is unaffected. Raise it further
  with `setProcessTimeout()` for large repositories.
- `StatsAmazonS3` now uses `getAwsS3Endpoint()` instead of `getRepositoryPath()`,
  consistent with every other AmazonS3 command.
- `Helper::deleteDirectory()` returns `false` when the given path is itself a symlink,
  instead of deleting the target. A tree containing symlinks can now be deleted
  completely; previously the final `rmdir()` failed.

### Fixed

- **`Backup\AmazonS3::removeOldRepository()` failed against an empty bucket.**
  `listObjectsV2` omits the `Contents` key entirely when a bucket holds no objects, and
  iterating the resulting null raised a PHP warning. On its own that is harmless, but an
  application whose error handler promotes warnings to exceptions — Symfony and Shopware
  both do — aborted the whole repository initialisation. Reached through
  `createRepository(true, RepositoryLocationTypes::AWSS3)` whenever the bucket was
  already empty: a first init with overwrite, or a re-init after the bucket was emptied.
- Two PHPStan level 8 errors in `Backup\AmazonS3::removeOldRepository()`; the bucket
  name is now checked before it reaches the AWS SDK.

### Migration

The public facades `Backup`, `Manage` and `Restore` are unchanged — code that only uses
them needs no changes.

Four things to check:

1. Custom classes implementing `CommandLineInterface` must return an array. Build
   option values as `'--flag='.$value` (one element) and place `'--'` before positional
   arguments.
2. `InvalidConfigurationException` can now be thrown from configuration setters, not
   only during execution. Widen `try` blocks to cover the configuration phase.
3. If you log, display or re-parse `ResultEntity::getCommandLine()`, note that it is now
   a shell-escaped, single-quoted string rather than the plain command line.
4. If you catch `\RuntimeException` around version detection, catch
   `MuckiRestic\Exception\InvalidConfigurationException` instead.

The setter guards validate the *shape* of a value (it must not start with a dash), not
whether it is trustworthy. A value like `rest:http://attacker/` or `s3:https://attacker/`
passes the guard but redirects the entire backup to an attacker-controlled server. If a
configuration value originates from untrusted input (e.g. an HTTP request), whitelist
the allowed scheme or prefix yourself before passing it in.
