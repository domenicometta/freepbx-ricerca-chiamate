# Publishing on GitHub

Use the **source archive** for a Git repository. The `ricercachiamate-*.tgz` files are installation packages for the PBX.

## First push

1. Extract the source archive on your workstation.
2. Create an empty private GitHub repository. Leave README, license, and .gitignore initialization unchecked.
3. From the extracted directory, run:

```bash
git init -b main
git add .
git status --short
git commit -m "Initial release of Call Search for FreePBX"
git remote add origin https://github.com/YOUR-USER/freepbx-ricerca-chiamate.git
git push -u origin main
```

For older Git versions, run `git init` and rename the branch after the first commit with `git branch -M main`.

## Release

Run the tests and build the packages before tagging the release.

```bash
php tests/offline.php
bash build.sh 16
bash build.sh 17
git tag -a v1.0.3 -m "Call Search for FreePBX 1.0.3"
git push origin v1.0.3
```

In **Releases → Draft a new release**, select the tag and attach the packages for FreePBX 16 and 17. Include SHA-256 checksums and note the verified FreePBX versions. Keep call recordings, logs, database exports, and local configuration files outside the repository.
