# Changes in this fork

This repository is a modified version of [WoltLab Suite Core](https://github.com/WoltLab/WCF),
branch `6.2`, based on commit `09ea8620b7`. The first changes were made in December 2026. WoltLab
GmbH is neither the author of these changes nor responsible for them.

The license is unchanged, see [LICENSE](LICENSE). The copyright notices in the source code and those
of the bundled libraries remain part of the distribution, because the licenses require it. The
modified files and the date of every change are recorded in the Git history:

```bash
git log 09ea8620b7..
```

## What is different

- **Display:** The copyright notice is no longer displayed in the footer of the website, in the ACP and
  during the installation. The credits remain part of the ACP.
- **Security:** Missing checks for permissions and user input have been added, see the history.
- **Architecture:** There are tests, a static analysis and a weekly comparison with the upstream
  version, see `.github/workflows`.

## What to consider for an update

- The version number is unchanged and there is no update package. The packages on the update server
  of WoltLab replace the files of this fork and therefore remove the changes.
- Reset the cache in the ACP. The compiled phrases and templates of the previous version may contain
  template scripting that is no longer evaluated.
- Rebuild the data of users in the ACP. Signatures are filtered again when they are processed.
- Plugins that call the actions `create` or `update` of a class based on `AbstractDatabaseObjectAction`
  with JavaScript have to implement `validateCreate()` or `validateUpdate()`. The generic validation is
  no longer sufficient, because it does not check the submitted data.

## Development

Run the tests, they require neither a database nor an installation:

```bash
php tests/run.php
```

Merge the changes of the upstream version regularly. Do not reformat or rename files without need, it
causes conflicts:

```bash
git fetch https://github.com/WoltLab/WCF.git 6.2
git merge FETCH_HEAD
```
