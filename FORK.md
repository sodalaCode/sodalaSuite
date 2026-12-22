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
- Import the language files `wcfsetup/install/lang/*.xml` again in the ACP. New phrases are not added
  otherwise.
- Delete the file `proxy_sourcemap.php` in the directory of the installation. It is no longer used.

## Changed behavior

These restrictions are intentional, but they may require changes to plugins or to existing content:

- **Templates and phrases:** The variable `$__wcf` provides a limited set of methods. For example,
  `$__wcf->getDB()` and `$__wcf->getTPL()` are not available.
- **Grid views and list views:** They are not accessible unless the class implements `isAccessible()`.
- **HTML in descriptions, notices, captions and online markings:** Scripts, forms, embedded pages and
  similar content are removed from the output. Ads and boxes of the type HTML are not affected.
- **SVG and XML files:** Files with active content cannot be uploaded and are skipped during the import
  of a style. The web server must permit the directive `Header` in `.htaccess` files if the module
  `mod_headers` is enabled.
- **Media files:** Files other than images are not accessible for guests if a login is required or
  while the website is offline.
- **Administrators with a connected account:** They have to enable multi-factor authentication before
  they are able to use the ACP.
- **Contact form:** Registered users cannot change their name and their email address.
- **Push notifications:** Only the services of the browser vendors are accepted.
- **Paid subscriptions:** Groups with administrative permissions are not assigned.
- **User names:** Invisible characters are not permitted. The names of guests have to follow the rules
  for registrations. Existing accounts are not affected.
- **Forms:** Submissions from other websites are rejected. A website that is served without HTTPS must
  not send the header `Referrer-Policy: no-referrer`.
- **Generic updates with JavaScript:** The action `update` is no longer available for cronjobs. For
  categories, only the columns that are part of the form are accepted.
- **Search for users:** It requires the permission to view the list of members and ignores the fields of
  protected profiles.
- **Search suggestions:** A keyword is suggested after it has been searched for five times.
- **Moderation:** Reports about content that is not accessible are not visible to moderators.
- **Images:** Metadata of JPEG and PNG files is removed without the extension Imagick, too.
- **Messages:** The size is limited to 1 MiB including the markup.
- **Lost passwords:** Links that have been sent before the update are invalid.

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
