# Security Policy

## Supported Versions

| Version | Supported                                |
|---------|------------------------------------------|
| 1.8.x   | :white_check_mark:                       |
| 1.7.x   | :white_check_mark: (critical fixes only) |
| < 1.7   | :x:                                      |

Supported restic binaries: 0.16.0 and newer.

## Reporting a Vulnerability

**Please do not report security vulnerabilities through public GitHub issues,
discussions or pull requests.**

Report them privately via GitHub's
[private vulnerability reporting](https://github.com/muckiware/restic/security/advisories/new).

Please include:

- affected version(s) of `muckiware/restic` and of the restic binary
- the repository location type involved (local, Amazon S3, SFTP)
- a description of the issue and its impact
- steps or a minimal proof of concept to reproduce it

## What to expect

- Acknowledgement of your report within **5 working days**
- An initial assessment within **14 days**
- A fix or mitigation for confirmed issues as soon as possible, released as a
  patch version and announced in a GitHub Security Advisory (with CVE where
  applicable)
- Credit in the advisory, unless you prefer to stay anonymous

We ask you to give us reasonable time to release a fix before any public
disclosure (coordinated disclosure, typically up to 90 days).

## Scope

In scope — issues in this library, for example:

- command or argument injection into the restic / ssh command line
  (e.g. via repository paths, tags, host names, SFTP host/user/key path)
- leaking secrets (repository password, AWS credentials) into command lines,
  logs, exceptions or result entities
- unintended destructive operations (e.g. deleting S3 bucket contents or
  snapshots beyond what was requested)

Out of scope:

- vulnerabilities in the restic binary itself — please report them to
  [restic](https://github.com/restic/restic/security)
- vulnerabilities in third-party dependencies (`symfony/process`,
  `aws/aws-sdk-php`, …) unless this library uses them in an insecure way
- the demo console app (`bin/console`, `src/App`), which is a development
  harness and not part of the shipped library
- insecure configuration on the user's side (weak repository passwords,
  world-readable key files, …)
