# muckiware/restic
PHP client for [restic](https://github.com/restic/restic) backup tool. This library provides a simple way to create and manage backups with restic. It uses repositories as storage for backups.
<div align="center">

[![Latest Stable Version](http://poser.pugx.org/muckiware/restic/v)](https://packagist.org/packages/muckiware/restic)
[![Total Downloads](http://poser.pugx.org/muckiware/restic/downloads)](https://packagist.org/packages/muckiware/restic)
[![PHP Version Require](http://poser.pugx.org/muckiware/restic/require/php)](https://packagist.org/packages/muckiware/restic)
[![Dependents](http://poser.pugx.org/muckiware/restic/dependents)](https://packagist.org/packages/muckiware/restic)
[![License](https://img.shields.io/github/license/shopware/shopware.svg)](https://github.com/shopware/shopware/blob/trunk/LICENSE)

</div>

# Requirements
- PHP 8.1 or higher
- Composer
- Restic as binary or installed on the system, see https://restic.readthedocs.io/en/stable/020_installation.html
- Restic version 0.16.0 or higher (tested with 0.16.5, 0.17.3, 0.18.1, 0.19.1 and 0.20.0)
- AWS account with S3 bucket, if you want to use Amazon S3 as external storage for the backup repository
- `ssh` client and key based access to an SFTP server, if you want to use SFTP as external storage for the backup repository
# Installation
```bash
composer require muckiware/restic
```
# Upgrading to 1.5.0

Version 1.5.0 fixes a critical command injection. Commands are no longer assembled as
shell strings but as argument lists executed without a shell.

If you only use `Backup`, `Manage` and `Restore`, nothing changes. If you implement
`CommandLineInterface` yourself, `getCommandLine()` now returns `array`:

```php
public static function getCommandLine(Configuration $configuration): array
{
    $command = [
        $configuration->getBinaryPath(),
        '--repo='.$configuration->getRepositoryPath(),
        'backup',
    ];

    if ($configuration->isJsonOutput()) {
        $command[] = '--json';
    }

    $command[] = '--';
    $command[] = (string) $configuration->getBackupPath();

    return $command;
}
```

Option values must be a single element (`'--host='.$host`, not `'--host', $host`), and
positional arguments belong after `'--'`. Configuration setters reject values starting
with a dash and throw `InvalidConfigurationException`.

`ResultEntity::getCommandLine()` also changes: it now returns the shell-escaped string
Symfony's `Process::getCommandLine()` produces for an array commandline, with every
token single-quoted (e.g. `'/usr/bin/restic' '--repo=/srv/repo' 'backup'` instead of
`/usr/bin/restic --repo=/srv/repo backup`). If you log, display or re-parse this value,
update accordingly.

The setter guards only validate the *shape* of a value, not whether it is trustworthy —
a value like `rest:http://attacker/` or `s3:https://attacker/` passes the guard but
redirects the backup to an attacker-controlled server. If you accept a repository path
or similar value from untrusted input (e.g. an HTTP request), you must whitelist the
allowed scheme or prefix yourself; this library does not do it for you.
# Usage
How to use the library. This php client interacts with the restic binary to create, manage and restore backups in and of a repository. The first step is always to create a backup repository as storage for the backup data. After that, you can create backups in this repository and check the backup data. And at least if its necessary, you can restore the backup data.

## Location of backup repository
The backup repository can be located on the local file system, on an external S3 storage or on an SFTP server. Currently this library supports AWS / AmazonS3 (`RepositoryLocationTypes::AWSS3`) and SFTP (`RepositoryLocationTypes::SFTP`) as external storage for the backup repository. More details about the Amazon Bucket configuration in the restic documentation https://restic.readthedocs.io/en/latest/080_examples.html#setting-up-restic-with-amazon-s3
### SFTP repository
An SFTP repository corresponds to `restic -r sftp:user@host:/srv/restic-repo`. Pass `RepositoryLocationTypes::SFTP` to any method of `Backup`, `Manage` and `Restore` and set the SFTP values instead of `setRepositoryPath()`:

```php
<?php declare(strict_types=1);

use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Library\Backup;

$backupClient = Backup::create();
$backupClient->setRepositoryPassword('12345%ASDEee'); //required
$backupClient->setSftpHost('backup.example.com'); //required
$backupClient->setSftpUsername('restic'); //required
$backupClient->setSftpRepositoryPath('/srv/restic-repo'); //required, absolute or relative to the home directory
$backupClient->setSftpPort(2222); //optional, default 22 or the port from ~/.ssh/config
$backupClient->setSftpPrivateKeyPath('/home/www-data/.ssh/id_ed25519'); //optional, ssh -i
$backupClient->setBackupPath('./path_to_backup_folder');

echo $backupClient->createRepository(false, RepositoryLocationTypes::SFTP)->getOutput();
echo $backupClient->createBackup(RepositoryLocationTypes::SFTP)->getOutput();
```

- restic starts the system `ssh` client. Authentication must work without interaction: a key file (`setSftpPrivateKeyPath()`), ssh-agent or `~/.ssh/config` of the user running PHP. Passwords are not supported by restic, `setSftpPassword()` has no effect.
- ssh runs with `-o BatchMode=yes`. The server's host key must already be in `~/.ssh/known_hosts` of that user (e.g. `ssh-keyscan -p 2222 backup.example.com >> ~/.ssh/known_hosts`), otherwise the command fails with `Host key verification failed`.
- `setSftpKnownHostsPath('/var/secrets/known_hosts')` pins the host keys to that file instead: ssh then runs with `-o "UserKnownHostsFile=<path>" -o StrictHostKeyChecking=yes`, so an unknown or changed host key fails the connection. The path must not contain quotes, backslashes, control characters or start with `-`.
- **Important:** SFTP servers close connections when no data is received from the client. This can happen when restic is processing huge amounts of unchanged data. To avoid this, the library always passes `-o ConnectTimeout=30 -o ServerAliveInterval=60 -o ServerAliveCountMax=240` to ssh (ConnectTimeout limits the connection setup to 30 s instead of the ~2 min kernel TCP timeout), which corresponds to these lines in `~/.ssh/config`:

  ```
  ConnectTimeout 30
  ServerAliveInterval 60
  ServerAliveCountMax 240
  ```

  Options on the ssh command line take precedence over `~/.ssh/config`, so these values cannot be changed there.
- With a port the repository uses the URL form `sftp://restic@backup.example.com:2222//srv/restic-repo`.
- `setSftpHost()` accepts host names and IPv4 addresses, `setSftpUsername()` letters, digits, `.`, `_` and `-`. Other values throw an `InvalidConfigurationException`, since restic hands them to ssh as arguments.
- `createRepository(true, RepositoryLocationTypes::SFTP)` throws an `ActionException`: an existing repository on the server is not deleted by this library.

### SSH probe
`MuckiRestic\Service\SshProbe` helps to set up an SFTP target without a shell: read the host keys of a server, let a user confirm the fingerprints, store the confirmed lines in a known_hosts file and test the connection against it.
```php
$probe = new \MuckiRestic\Service\SshProbe();

$lines = $probe->scanHostKeys('backup.example.com', 2222); //list of known_hosts lines, ActionException if the server offers no key
foreach ($lines as $line) {
    echo $probe->fingerprint($line), PHP_EOL; //SHA256:... as shown by ssh-keygen -l
}

$result = $probe->testConnection('backup.example.com', 2222, 'restic', '/path/id_ed25519', '/path/known_hosts', 15.0);
$result->isSuccess();
$result->isHostKeyMismatch(); //host key unknown or different from the known_hosts file
$result->getMessage(); //fixed text, no raw ssh output
```
Both calls never wait for input (`BatchMode=yes`, closed stdin, `ConnectTimeout`) and are cut off after the given timeout. Host and user name are validated like `setSftpHost()` and `setSftpUsername()`.
## Overview commands
This gives you an overview of the possible methods of the framework. The default value for repositoryLocationTypes is local.
### MuckiRestic\Library\Backup\Backup::_[method]_;
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Backup;

class MyClass
{
    public function myMethod(): void
    {
        try {
        
            $backupClient = Backup::create();
            //configuration settings
            ...
            $backupClient->[method]
            ...
```
| Method             | Parameter variable name [type of variable]                                                                            | Description                                                               |
|:-------------------|:------------------------------------------------------------------------------------|:--------------------------------------------------------------------------|
| createRepository() | $overwrite[bool], <br/>$repositoryLocationTypes[RepositoryLocationTypes] (optional) | Creates a new backup repository                                           |
| createBackup()     | $repositoryLocationTypes[RepositoryLocationTypes] (optional)                        | Creates a backup with and creates a new snapshot in the backup repository |
| checkBackup()      | $repositoryLocationTypes[RepositoryLocationTypes] (optional)                        | Checks a repository and reads all data for testing                        |

### MuckiRestic\Library\Backup\Manage::_[method]_;
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Manage;

class MyClass
{
    public function myMethod(): void
    {
        try {
        
            $manageClient = Manage::create();
            //configuration settings
            ...
            $manageClient->[method]
            ...
```
| Method               | Parameter variable name [type of variable]                   | Description                                                                     |
|:---------------------|:-------------------------------------------------------------|:--------------------------------------------------------------------------------|
| getSnapshots()       | $repositoryLocationTypes[RepositoryLocationTypes] (optional) | Get a list of all snapshots in specific repository                              |
| removeSnapshots()    | $repositoryLocationTypes[RepositoryLocationTypes] (optional) | Removes snapshots by snapshot ids                                               |
| removeSnapshotById() | $repositoryLocationTypes[RepositoryLocationTypes] (optional) | Removes a snapshot by specific snapshot id                                      |
| executePrune()       | $repositoryLocationTypes[RepositoryLocationTypes] (optional) | Performance a clean up of old items after a remove command. Its saved hd space. |
| getRepositoryStats() | $repositoryLocationTypes[RepositoryLocationTypes] (optional) | Get a list of statistic values of a specific repository                         |
| repairRepository()   | $repositoryLocationTypes[RepositoryLocationTypes] (optional) | Runs `restic repair index\|packs\|snapshots`, selected by `setRepairType()`      |
| listSnapshotFiles()  | $repositoryLocationTypes[RepositoryLocationTypes] (optional) | Lists files and directories of a snapshot (`restic ls --json`), see below       |
| findFiles()          | $repositoryLocationTypes[RepositoryLocationTypes] (optional) | Finds files and directories in all snapshots (`restic find --json`), see below  |

The stats mode is set with `setStatsMode(StatsModes::RAW_DATA)` before the call (`restore-size`, `files-by-contents`, `raw-data`, `blobs-per-file`); without it restic's default mode is used.

### MuckiRestic\Library\Restore::_[method]_;
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Restore;

class MyClass
{
    public function myMethod(): void
    {
        try {
        
            $restoreClient = Restore::create();
            //configuration settings
            ...
            $restoreClient->[method]
            ...
```
| Method             | Parameter variable name [type of variable]                                                                            | Description                              |
|:-------------------|:------------------------------------------------------------------------------------|:-----------------------------------------|
| createRestore() | $overwrite[bool], <br/>$repositoryLocationTypes[RepositoryLocationTypes] (optional) | Creates a restore of a specific snapshot |

## Process timeouts
Every restic command is executed as a separate process with a time limit. The limit applies to all three
clients — `Backup`, `Manage` and `Restore` — because they share the same configuration base, so you set it
once on the client you are working with.

| Method | Parameter variable name [type of variable] | Description |
|:-------|:-------------------------------------------|:------------|
| setProcessTimeout() | $seconds[float\|null] | Wall clock limit for one restic process. Default `3600.0` |
| getProcessTimeout() | — | Returns the current wall clock limit |
| setProcessIdleTimeout() | $seconds[float\|null] | Abort the process after this long without output. Default `null`, disabled |
| getProcessIdleTimeout() | — | Returns the current idle limit |

Both accept an integer as well; `setProcessTimeout(7200)` is fine.

### Wall clock timeout
The default is one hour. A first backup, or a `prune` on a repository that has grown over time, regularly
takes longer than that, so raise it for large repositories:

```php
$backupClient = Backup::create();
$backupClient->setProcessTimeout(14400);   // four hours
```

Pass `null` to remove the limit entirely. Do that only where something else can stop a runaway process — a
message queue worker with its own `--time-limit`, for example:

```php
$backupClient->setProcessTimeout(null);    // no limit
```

`0` and negative values are rejected with an `InvalidConfigurationException`. This is deliberate: Symfony
reads a timeout of `0` as "no limit", and an integer field left empty in a configuration UI yields exactly
`0`. Without the check, a forgotten setting would silently produce a backup process that can never time out.
Use `null` when you mean it.

### Idle timeout
The idle timeout is off by default. When set, the process is aborted if restic produces no output for that
long, which catches a hung process without putting a ceiling on a legitimately long run:

```php
$backupClient->setProcessTimeout(null);        // a backup may take as long as it needs
$backupClient->setProcessIdleTimeout(300);     // but five minutes of silence means it is stuck
```

Be careful when combining this with `setJsonOutput(false)`. With `--json` restic emits status messages
continuously, so silence is a reliable signal. Without it, and for `check`, `prune` and `unlock`, output can
pause for longer stretches during normal operation and a low idle timeout will cut a healthy run short.

## Create a new backup repository
You will need first the backup object of the library, for to use the **createRepository** method. Import this class with `use MuckiRestic\Library\Backup;`. The Backup-class has a static `create`-method for to get the Backup object, like this `$backupClient = Backup::create();`. With this create, you have access to all the Backup methods. The `$backupClient->createRepository()` method initialize a new repository and  need the required parameters _password_ and the _repositoryPath_. The repositoryPath is where the backup data will be stored and the password is used to encrypt the backup data. It's required for all operations on the repository. It has to be set by the two setting methods `$backupClient->setRepositoryPassword('1234')` and `$backupClient->setRepositoryPath('./path_to_repository')`<br>
Optionally you can set the path for the restic binary, with `$backupClient->setBinaryPath('./bin/restic_0.17.3_linux_386')`. This is necessary if the restic binary is not installed in the local system. 

The method `createRepository()` returns the object `ResultEntity`.

The method `getOutput` of the object `ResultEntity` returns the output of the restic command. If an error occurs, an exception will be thrown.
### Example for local repository
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Backup;

class BackupService
{
    public function createRepository(): void
    {
        try {
        
            $backupClient = Backup::create();
            $backupClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $backupClient->setRepositoryPassword('12345%ASDEee'); //required
            $backupClient->setRepositoryPath('./path_to_repository'); //required

            echo $backupClient->createRepository()->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
### Example for Amazon S3 storage
```php
<?php declare(strict_types=1);

use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Library\Backup;

class BackupService
{
    public function createRepository(): void
    {
        try {
        
            $backupClient = Backup::create();
            $backupClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $backupClient->setRepositoryPassword('12345%ASDEee'); //required
            $backupClient->setAwsAccessKeyId('AABBCCDDYUI4T123WIZY'); //required
            $backupClient->setAwsSecretAccessKey('xLqWLrN1yfrJ+r2zlnpoMY3eDXdHmdnne8T+Y2XZ'); //required
            $backupClient->setAwsRegion('eu-central-1'); //required
            $backupClient->setAwsS3Endpoint('s3:https://s3.amazonaws.com/my-restic-bucket'); //required
            $backupClient->setAwsS3BucketName('my-restic-bucket'); //required

            echo $backupClient->createRepository(RepositoryLocationTypes::AWSS3)->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
## Create a backup
Next step, create a backup into the repository by using the method `$backupClient->createBackup()`. Also, this method will returns the object `ResultEntity`. The backup path is required for the backup operation. It has to be set by the method `$backupClient->setBackupPath('./path_to_backup_folder')`.<br>
Every backup process creates a new **snapshot** of the backup data in the repository. These **snapshots** are represented by an individually hash string.
### Example for local repository
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Backup;

class BackupService
{
    public function createBackup(): void
    {
        try {
        
            $backupClient = Backup::create();
            $backupClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $backupClient->setRepositoryPassword('12345%ASDEee'); //required
            $backupClient->setRepositoryPath('./path_to_repository'); //required
            $backupClient->setBackupPath('./path_to_backup_folder'); //required
            
            echo $backupClient->createBackup()->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
### Example for Amazon S3 storage
```php
<?php declare(strict_types=1);

use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Library\Backup;

class BackupService
{
    public function createBackup(): void
    {
        try {
        
            $backupClient = Backup::create();
            $backupClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $backupClient->setRepositoryPassword('12345%ASDEee'); //required
            $backupClient->setBackupPath('./path_to_backup_folder'); //required
            $backupClient->setAwsAccessKeyId('AABBCCDDYUI4T123WIZY'); //required
            $backupClient->setAwsSecretAccessKey('xLqWLrN1yfrJ+r2zlnpoMY3eDXdHmdnne8T+Y2XZ'); //required
            $backupClient->setAwsRegion('eu-central-1'); //required
            $backupClient->setAwsS3Endpoint('s3:https://s3.amazonaws.com/my-restic-bucket'); //required
            $backupClient->setAwsS3BucketName('my-restic-bucket'); //required
            
            echo $backupClient->createBackup(RepositoryLocationTypes::AWSS3)->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
### Exclude patterns
`setExcludes(array $excludes)` replaces and `addExclude(string $exclude)` extends the list of exclude patterns of the backup. Each pattern becomes one `--exclude=` option of `restic backup` and uses restic's own pattern syntax (absolute paths, globs such as `*.tmp`). Empty patterns and patterns starting with a dash are rejected with an `InvalidConfigurationException`. The list is empty by default and applies to local and Amazon S3 repositories.

```php
$backupClient->setBackupPath('/host/var');
$backupClient->setExcludes([
    '/host/var/lib/docker',
    '/host/var/cache',
]);
$backupClient->addExclude('/host/var/tmp');
```

## Check the backup
After the backup process, it makes sense to check the backup data. The method `$backupClient->checkBackup()` will return the object `ResultEntity`. The method `getOutput` of the object `ResultEntity` returns the output of the restic command simple as string. If an error occurs, an exception will be thrown.
### Example for local repository
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Backup;

class BackupService
{
    public function createBackup(): void
    {
        try {
        
            $backupClient = Backup::create();
            $backupClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $backupClient->setRepositoryPassword('1234'); //required
            $backupClient->setRepositoryPath('./path_to_repository'); //required
            
            echo $backupClient->checkBackup()->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
### Example for Amazon S3 storage
```php
<?php declare(strict_types=1);

use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Library\Backup;

class BackupService
{
    public function createBackup(): void
    {
        try {
        
            $backupClient = Backup::create();
            $backupClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $backupClient->setRepositoryPassword('1234'); //required
            $backupClient->setAwsAccessKeyId('AABBCCDDYUI4T123WIZY'); //required
            $backupClient->setAwsSecretAccessKey('xLqWLrN1yfrJ+r2zlnpoMY3eDXdHmdnne8T+Y2XZ'); //required
            $backupClient->setAwsRegion('eu-central-1'); //required
            $backupClient->setAwsS3Endpoint('s3:https://s3.amazonaws.com/my-restic-bucket'); //required
            $backupClient->setAwsS3BucketName('my-restic-bucket'); //required
            
            echo $backupClient->checkBackup(RepositoryLocationTypes::AWSS3)->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
## Manage backups
The library provides methods for to manage backups. Import this class with `use MuckiRestic\Library\Manage;`.
## Get list of snapshots
You can get list of all snapshots of a repository with the method `$manageClient->getSnapshots()`. The method `getSnapshots` returns the object `ResultEntity`. The method `getOutput` of the object `ResultEntity` returns the output of the restic command simple as string. If an error occurs, an exception will be thrown.
### Example for local repository
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Manage;

class ManageService
{
    public function getSnapshotList(): void
    {
        try {
        
            $manageClient = Manage::create();
            $manageClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $manageClient->setRepositoryPassword('1234'); //required
            $manageClient->setRepositoryPath('./path_to_repository'); //required
            
            echo $manageClient->getSnapshots()->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
### Example for Amazon S3 storage
```php
<?php declare(strict_types=1);

use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Library\Manage;

class ManageService
{
    public function getSnapshotList(): void
    {
        try {
        
            $manageClient = Manage::create();
            $manageClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $manageClient->setRepositoryPassword('1234'); //required
            $manageClient->setAwsAccessKeyId('AABBCCDDYUI4T123WIZY'); //required
            $manageClient->setAwsSecretAccessKey('xLqWLrN1yfrJ+r2zlnpoMY3eDXdHmdnne8T+Y2XZ'); //required
            $manageClient->setAwsRegion('eu-central-1'); //required
            $manageClient->setAwsS3Endpoint('s3:https://s3.amazonaws.com/my-restic-bucket'); //required
            $manageClient->setAwsS3BucketName('my-restic-bucket'); //required
            
            echo $manageClient->getSnapshots(RepositoryLocationTypes::AWSS3)->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
## Remove snapshot by id
You can remove a snapshot of a repository by id with the method `$manageClient->getSnapshots()`. The method `getSnapshots` returns the object `ResultEntity`. The method `getOutput` of the object `ResultEntity` returns the output of the restic command simple as string. If an error occurs, an exception will be thrown.
### Example
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Manage;

class ManageService
{
    public function getSnapshotList(): void
    {
        try {
        
            $manageClient = Manage::create();
            $manageClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $manageClient->setRepositoryPassword('1234'); //required
            $manageClient->setRepositoryPath('./path_to_repository'); //required
            $manageClient->setSnapshotId('snapshot_id'); //required
            
            echo $manageClient->removeSnapshotById()->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
### Example for Amazon S3 storage
```php
<?php declare(strict_types=1);

use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Library\Manage;

class ManageService
{
    public function getSnapshotList(): void
    {
        try {
        
            $manageClient = Manage::create();
            $manageClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $manageClient->setRepositoryPassword('1234'); //required
            $manageClient->setSnapshotId('snapshot_id'); //required
            $manageClient->setAwsAccessKeyId('AABBCCDDYUI4T123WIZY'); //required
            $manageClient->setAwsSecretAccessKey('xLqWLrN1yfrJ+r2zlnpoMY3eDXdHmdnne8T+Y2XZ'); //required
            $manageClient->setAwsRegion('eu-central-1'); //required
            $manageClient->setAwsS3Endpoint('s3:https://s3.amazonaws.com/my-restic-bucket'); //required
            $manageClient->setAwsS3BucketName('my-restic-bucket'); //required
            
            echo $manageClient->removeSnapshotById(RepositoryLocationTypes::AWSS3)->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
## Remove old snapshots
You can remove old snapshots of a repository with the method `$manageClient->removeSnapshots()`. This is kind a like a cleanup run for the repository. The method `removeSnapshots` returns as always the object `ResultEntity`. The method `getOutput` of the object `ResultEntity` returns the output of the restic command simple as string. If an error occurs, an exception will be thrown.<br>
This cleanup run needs to be setup with the keep-parameters, which defined the number of daily, weekly, monthly and yearly snapshots to keep. The method `setKeepDaily(int $keepDaily)`, `setKeepWeekly(int $keepWeekly)`, `setKeepMonthly(int $keepMonthly)` and `setKeepYearly(int $keepYearly)` are used to set the keep-parameters.
### default keep-parameters
| Parameter | value |
|:----------|:------|
| $keepDaily    | 7     |
| $keepWeekly    | 5     |
| $keepMonthly    | 12    |
| $keepYearly    | 75    |
More details about the keep-parameters you can find in the restic documentation https://restic.readthedocs.io/en/latest/060_forget.html#removing-snapshots-according-to-a-policy
### Example for local repository
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Manage;

class ManageService
{
    public function removeOldSnapshots(): void
    {
        try {
        
            $manageClient = Manage::create();
            $manageClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $manageClient->setRepositoryPassword('1234'); //required
            $manageClient->setRepositoryPath('./path_to_repository'); //required
            $manageClient->setKeepDaily(1); //optional
            $manageClient->setKeepWeekly(2); //optional
            $manageClient->setKeepMonthly(4); //optional
            $manageClient->setKeepYearly(5); //optional
            
            echo $manageClient->removeSnapshots()->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
### Example for Amazon S3 storage
```php
<?php declare(strict_types=1);

use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Library\Manage;

class ManageService
{
    public function removeOldSnapshots(): void
    {
        try {
        
            $manageClient = Manage::create();
            $manageClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $manageClient->setRepositoryPassword('1234'); //required
            $manageClient->setKeepDaily(1); //optional
            $manageClient->setKeepWeekly(2); //optional
            $manageClient->setKeepMonthly(4); //optional
            $manageClient->setKeepYearly(5); //optional
            $manageClient->setAwsAccessKeyId('AABBCCDDYUI4T123WIZY'); //required
            $manageClient->setAwsSecretAccessKey('xLqWLrN1yfrJ+r2zlnpoMY3eDXdHmdnne8T+Y2XZ'); //required
            $manageClient->setAwsRegion('eu-central-1'); //required
            $manageClient->setAwsS3Endpoint('s3:https://s3.amazonaws.com/my-restic-bucket'); //required
            $manageClient->setAwsS3BucketName('my-restic-bucket'); //required
            
            echo $manageClient->removeSnapshots(RepositoryLocationTypes::AWSS3)->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```
## Repair a repository
`$manageClient->repairRepository()` runs `restic repair`, which exists since restic 0.16.0; older binaries are rejected with an `InvalidConfigurationException` before restic is called. The subcommand is selected with `setRepairType()` and the enum `MuckiRestic\Core\RepairTypes`. The method returns a `ResultEntity`, `getOutput()` contains the plain text output of restic.

| RepairTypes | restic command          | Description                | Options                                                                                  |
|:------------|:------------------------|:---------------------------|:-----------------------------------------------------------------------------------------|
| `INDEX`     | `restic repair index`     | Build a new index          | `setRepairReadAllPacks(true)` → `--read-all-packs`                                       |
| `PACKS`     | `restic repair packs`     | Salvage damaged pack files | `setRepairPackIds([...])` – **required**, the pack ids reported by `restic check`        |
| `SNAPSHOTS` | `restic repair snapshots` | Repair snapshots           | `setRepairForget(true)` → `--forget`, `setRepairDryRun(true)` → `--dry-run`, `setSnapshotIds([...])` limits the repair to these snapshots (all snapshots if empty) |

Options are only passed to the subcommand that supports them.

```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Manage;
use MuckiRestic\Core\RepairTypes;

$manageClient = Manage::create();
$manageClient->setBinaryPath('/var/www/html/bin/restic_0.18.1_linux_386');
$manageClient->setRepositoryPassword('1234');
$manageClient->setRepositoryPath('./Repository');

// rebuild the index
$manageClient->setRepairType(RepairTypes::INDEX);
echo $manageClient->repairRepository()->getOutput();

// salvage damaged packs, then repair the affected snapshots
$manageClient->setRepairType(RepairTypes::PACKS);
$manageClient->setRepairPackIds(['5ec0d1c8...']);
$manageClient->repairRepository();

$manageClient->setRepairType(RepairTypes::SNAPSHOTS);
$manageClient->setRepairForget(true);
$manageClient->repairRepository();
```
For Amazon S3 repositories pass `RepositoryLocationTypes::AWSS3` to `repairRepository()`, configured as in the other Amazon S3 examples.

## List files in a snapshot
`$manageClient->listSnapshotFiles()` runs [`restic ls --json`](https://restic.readthedocs.io/en/stable/045_working_with_repos.html#listing-files-in-a-snapshot) for the snapshot set with `setSnapshotId()` – a snapshot id or `latest`. `getResticResponse()` returns a `MuckiRestic\Entity\Result\ResticResponse\SnapshotFiles` object, `getOutput()` still contains the raw newline-delimited JSON of restic.

| Option                          | restic             | Description                                                            |
|:--------------------------------|:-------------------|:-----------------------------------------------------------------------|
| `setSnapshotId(string)`         | `<snapshotID>`     | **required**, snapshot id or `latest`                                  |
| `setLsPaths([...])` / `addLsPath()` | `[dir...]`     | limits the listing to these paths inside the snapshot (all if empty)   |
| `setLsRecursive(true)`          | `--recursive`      | lists the given paths including all subdirectories                     |

`SnapshotFiles` offers `getSnapshot()`, `getNodes()`, `getFiles()`, `getDirectories()`, `getNodesByType()` and `toArray()`. `toJson()` (or `json_encode()`, the class implements `JsonSerializable`) returns a JSON document with the same structure for all supported restic versions; the restic-internal fields `struct_type` and `message_type` are removed:

```json
{
  "snapshot": {"id": "a7647c10fedd...", "short_id": "a7647c10", "time": "2026-12-02T19:29:33+01:00", "paths": ["/var/www/html/files"], "hostname": "shop01", "...": "..."},
  "nodes": [
    {"name": "files", "type": "dir", "path": "/var/www/html/files", "mode": 2147484141, "permissions": "drwxr-xr-x", "mtime": "...", "...": "..."},
    {"name": "a.txt", "type": "file", "path": "/var/www/html/files/a.txt", "size": 2, "mode": 420, "permissions": "-rw-r--r--", "mtime": "...", "...": "..."}
  ]
}
```

```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Manage;
use MuckiRestic\Entity\Result\ResticResponse\SnapshotFiles;

$manageClient = Manage::create();
$manageClient->setBinaryPath('/var/www/html/bin/restic_0.18.1_linux_386');
$manageClient->setRepositoryPassword('1234');
$manageClient->setRepositoryPath('./Repository');
$manageClient->setSnapshotId('latest');
$manageClient->setLsPaths(['/var/www/html/files/media']);
$manageClient->setLsRecursive(true);

/** @var SnapshotFiles $snapshotFiles */
$snapshotFiles = $manageClient->listSnapshotFiles()->getResticResponse();

$json = $snapshotFiles->toJson();
foreach ($snapshotFiles->getFiles() as $file) {
    echo $file['path'].' ('.$file['size'].' bytes)'.PHP_EOL;
}
```
For Amazon S3 repositories pass `RepositoryLocationTypes::AWSS3` to `listSnapshotFiles()`, configured as in the other Amazon S3 examples.

## Find files in snapshots
`$manageClient->findFiles()` runs [`restic find --json`](https://restic.readthedocs.io/en/stable/045_working_with_repos.html#finding-files-and-directories) with the patterns set by `setFindPatterns()` over all snapshots of the repository. `getResticResponse()` returns a `MuckiRestic\Entity\Result\ResticResponse\FoundFiles` object, `getOutput()` still contains the raw JSON of restic.

| Option                                    | restic             | Description                                                                 |
|:------------------------------------------|:-------------------|:----------------------------------------------------------------------------|
| `setFindPatterns([...])` / `addFindPattern()` | `PATTERN...`   | **required**, file or directory names / glob patterns, e.g. `*.json`        |
| `setFindIgnoreCase(true)`                 | `--ignore-case`    | case-insensitive matching                                                   |
| `setFindOldest(string)`                   | `--oldest`         | oldest modification date/time of a match, e.g. `2026-01-01`                |
| `setFindNewest(string)`                   | `--newest`         | newest modification date/time of a match, e.g. `2026-12-31 18:00`          |
| `setFindSnapshotIds([...])`               | `--snapshot`       | only search these snapshots (all if empty)                                  |
| `setFindHosts([...])`                     | `--host`           | only snapshots of these hosts                                               |
| `setFindTags([...])`                      | `--tag`            | only snapshots with these tags, `'a,b'` means both tags                     |
| `setFindSnapshotPaths([...])`             | `--path`           | only snapshots that include all of these (absolute) backup paths            |

The find options are separate from the backup options (`setHostName()`, `setTags()`, `setSnapshotIds()`), so a client configured for backups does not silently filter the search. Searching for blob, tree or pack ids (`--blob`, `--tree`, `--pack`) is not supported.

`FoundFiles` offers `getSnapshots()`, `getSnapshotIds()`, `getTotalHits()`, `hasMatches()`, `getMatches()` (all matches, each with its `snapshot` id), `getMatchesBySnapshotId()` (full or short id), `getPaths()` (distinct paths) and `toArray()`. `toJson()` (or `json_encode()`) returns the structure restic reports, identical for all supported restic versions. Snapshots without a match are not part of the result:

```json
[
  {
    "snapshot": "9be1ad874e33c331781eff906c2d3e49b76e543a6a4182ff0bb664d6f1f779e4",
    "hits": 1,
    "matches": [
      {"path": "/var/www/html/files/config.json", "type": "file", "size": 2, "mode": 420, "permissions": "-rw-r--r--", "mtime": "...", "...": "..."}
    ]
  }
]
```

```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Manage;
use MuckiRestic\Entity\Result\ResticResponse\FoundFiles;

$manageClient = Manage::create();
$manageClient->setBinaryPath('/var/www/html/bin/restic_0.18.1_linux_386');
$manageClient->setRepositoryPassword('1234');
$manageClient->setRepositoryPath('./Repository');
$manageClient->setFindPatterns(['*.json', 'config.php']);
$manageClient->setFindIgnoreCase(true);
$manageClient->setFindOldest('2026-01-01');

/** @var FoundFiles $foundFiles */
$foundFiles = $manageClient->findFiles()->getResticResponse();

foreach ($foundFiles->getMatches() as $match) {
    echo $match['snapshot'].': '.$match['path'].PHP_EOL;
}
```
For Amazon S3 repositories pass `RepositoryLocationTypes::AWSS3` to `findFiles()`, configured as in the other Amazon S3 examples.

## Restore a backup
You can restore a backup from a repository with the method `$restoreClient->restoreBackup()`. The method `restoreBackup` returns also the object `ResultEntity`. The method `getOutput` of the object `ResultEntity` returns the output of the restic command simple as string. If an error occurs, an exception will be thrown.<br>
As default the method `restoreBackup` will restore the latest snapshot. Optionally you can set the snapshot hash with the method `setRestoreItem(string $snapshotHash)`. The snapshot hash you can get from the method `getSnapshots`.<br>
### Example for local repository
```php
<?php declare(strict_types=1);

use MuckiRestic\Library\Restore;

class RestoreService
{
    public function createRestore(): void
    {
        try {
        
            $restoreClient = Restore::create();
            $restoreClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $restoreClient->setRepositoryPassword('1234'); //required
            $restoreClient->setRepositoryPath('./path_to_repository'); //required
            $restoreClient->setRestoreTarget('./path_to_restore_folder'); //required
            $restoreClient->setRestoreItem('snapshot_hash'); //optional
            
            echo $restoreClient->createRestore()->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```

### Example for Amazon S3 storage
```php
<?php declare(strict_types=1);

use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Library\Restore;

class RestoreService
{
    public function createRestore(): void
    {
        try {
        
            $restoreClient = Restore::create();
            $restoreClient->setBinaryPath('./bin/restic_0.17.3_linux_386'); //optional
            $restoreClient->setRepositoryPassword('1234');
            $restoreClient->setRestoreTarget('./path_to_restore_folder');
            $restoreClient->setRestoreItem('snapshot_hash'); //optional
            $restoreClient->setAwsAccessKeyId('AABBCCDDYUI4T123WIZY'); //required
            $restoreClient->setAwsSecretAccessKey('xLqWLrN1yfrJ+r2zlnpoMY3eDXdHmdnne8T+Y2XZ'); //required
            $restoreClient->setAwsRegion('eu-central-1'); //required
            $restoreClient->setAwsS3Endpoint('s3:https://s3.amazonaws.com/my-restic-bucket'); //required
            $restoreClient->setAwsS3BucketName('my-restic-bucket'); //required
            
            echo $restoreClient->createRestore(RepositoryLocationTypes::AWSS3)->getOutput();
        
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}
```

## Use as cli app
Checkout the App folder for to run as cli command
```shell
bin/console muwa:restic:client --help
```
Get version of restic binary
```shell
bin/console muwa:restic:client --Version
```
### Init a new backup repository
```shell
bin/console muwa:restic:client --Init <Repository> <Password>
```
- _Repository_ - Free of choice, where the backup data will be stored.<br>
- _Password_ - Password for the backup repository, which is used to encrypt the backup data. It's required for all operations on the repository.
  Init a new backup repository
### Create a backup
```shell
bin/console muwa:restic:client --Backup <Repository> <Password> <Backup>
```
- _Repository_ - Path to the backup repository<br>
- _Password_ - Password for the backup repository.
- _Backup_ - Path to data which should be backed up. This can be a single file or a folder. If the path is a folder, all files and subfolders will be backed up.
### Check the backup, by getting a list of all snapshots
```shell
bin/console muwa:restic:client --Snapshots <Repository> <Password>
```
- _Repository_ - Path to the backup repository<br>
- _Password_ - Password for the backup repository.
### Remove specific snapshot
```shell
bin/console muwa:restic:client --Snapshots <Repository> <Password> -r --snapshotId <SnapshotId>
```
- _Repository_ - Path to the backup repository<br>
- _Password_ - Password for the backup repository.
### Remove old snapshots
```shell
bin/console muwa:restic:client --Forget <Repository> <Password>
```
- _Repository_ - Path to the backup repository<br>
- _Password_ - Password for the backup repository.
# Testing
Run phpunit tests
```shell
./vendor/bin/phpunit --configuration=phpunit.xml
./vendor/bin/phpunit --configuration=phpunit_without_integration.xml
```
Run phpstan tests
```shell
composer run-script phpstan
```
# License
MIT License (MIT). Please see LICENSE File for more information.

# Notice
If you run muckiware/restic on a ddev/Docker environment, you could get a **read/error** of the backup files. In this case, check the mutagen status, and enable the mutagen sync. This library is only checked on a Linux and MacOS environment. All components are also available for Windows, but no warranty that is also working on a Windows environment.
