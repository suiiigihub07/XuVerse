# Edit and Publish XuVerse

Public content has one source: the JSON files and Markdown in `content/`. The public website and downloadable writing PDFs use this source. Historical CMS records remain in MySQL privately; editorial CMS pages explain why they are read-only. Account, password and avatar tools continue using MySQL and uploads.

The optional project `home_summary` supplies the short Selected Works caption; it falls back to the project summary. Media defaults to Photographs and also includes Videos and Published Work. YouTube posters are served locally, and the 16:9 video player loads on demand. See [CONTENT-GUIDE.md](CONTENT-GUIDE.md) for portrait replacement, gallery credits and content editing.

Open **Dashboard → Website content** on either localhost or the hosted site. On localhost, saving updates the canonical source and makes a private backup. In the hosted editor, **Download change file** validates the edit and downloads a JSON file, including any selected images. It does not change the active release. Open **Import a hosted change file** in the local dashboard, review the old and proposed values, and choose **Apply to local preview**. The importer checks that the record still matches the version edited online. If it has changed, open the current version and remake the edit. Keep downloaded change files private. **Undo last local save** restores the private backup if the edited files and checkout still match.

1. Edit in the dashboard, or edit the canonical JSON and Markdown directly. Keep the title/subtitle/date blocks, authored-date precision, references, caveats and stable slugs. `published_at` is separate from the authored date.
2. Preview at `http://localhost/xuverse/`. Other computers must pull the repository to receive changes.
3. In the project terminal run `python scripts/publish.py --message "Describe your edit"`. This validates, regenerates affected PDFs, checks PHP and content hashes, stages only application files, commits, pushes to existing `origin/main`, uploads and verifies a complete isolated release over FTPS, then switches the active pointer.
4. Open the hosted site and `release.json` in a browser. Check the rendered writing, PDF, and any changed interaction. InfinityFree's browser challenge can prevent ordinary HTTP clients from reading the site. The private receipt tracks activation and browser verification separately.

Draft entries remain local and are excluded from public pages and PDF generation. Publish stops before any Git push or hosting transfer if a canonical article, project, media or Published entry is still a draft. It checks again after building and rejects concurrent source changes around staging and committing. Review drafts for publication, or preserve unfinished material in a private backup outside `content/` before publishing. Saving locally does not set a publication timestamp.

`--prepare` runs validation and stages the allowed changes without committing, pushing or deploying. Review `git diff --cached` before publishing. The optional `scripts/Publish.ps1` wrapper calls the same Python command on systems that allow PowerShell scripts. This workstation blocks PowerShell scripts; use the Python command without changing that policy. Unrelated presentation files are never staged by Publish. The host often drops connections, so Publish reconnects and repeats the interrupted step, up to five tries for each. A push failure, or an upload that keeps failing, stops publication; rerunning resumes the same verified revision. No SQL import, directory mirror or upload replacement is part of Publish.

## Private access and release storage

Existing Git Credential Manager handles GitHub authentication. FTPS configuration lives outside this repository at `~/.codex/private-config/xuverse-deploy.json`, or select a private file with `python scripts/publish.py --config <path>`. Keys: `host`, optional `connect_ip`, `user`, `password`, `root`, `base_url`. Never copy it into Git or the web root. The confirmed account is InfinityFree, document root `/htdocs`, hostname `ftpupload.net`, port 21. TLS certificate verification is required even when the provider-documented IP is used for DNS recovery.

The local Publish workflow uses the existing authorised credentials. No new GitHub token, Actions access or deployment secret is required. Composer dependencies remain the existing locked host installation; releases share that directory. Updating dependencies needs a separately reviewed backup and installation.

Code, public content and public assets are staged in hidden `.xuverse-releases/<full-commit-SHA>/` directories. Every uploaded file is read back and SHA-256 checked before `.ready` is written. A single FTP rename replaces `.xuverse-active`. The stable router reads that pointer once per request; revision-specific asset URLs keep a page's assets on its release. Runtime uploads, database, private configuration and login counters live outside release directories. The original root code is retained.

Before the first routing installation, Publish privately backs up the host's configuration, routing and uploads. Database migrations are unnecessary for this architecture. The complete local database/upload/code backup is outside the web root. `output/`, the handoff, audit records, SQL exports, private configuration and backups are excluded from release and denied HTTP access.

When `scripts/release-router.php` changes, Publish updates the router on the host after the release files are verified and before the pointer switches. It replaces an active router only if that file exactly matches a version in the history of the revision being published, uploads and reads back the new file first, and restores the earlier one if the final check fails. Any other file is left unchanged and Publish stops before uploading the release, reporting its SHA-256. A private copy is kept in the `~/.codex/private-backups/` folder that Publish prints. Compare that copy with `scripts/release-router.php` before deciding what to do. Rollback does not change the router, so router changes must keep working with retained releases.

Run the router and dropped-connection checks with `python -m unittest discover -s scripts -p "test_*.py"`. They do not contact GitHub or the host.

## Rollback and failure drill

Run `python scripts/publish.py --rollback <previous-full-commit-SHA>`. It verifies every retained release file and then atomically switches the pointer. It changes no MySQL records, runtime uploads or account settings. Verify the browser and `release.json` after rollback.

Run `python scripts/publish.py --deploy <GitHub-main-SHA> --fail-after 3` for the staging-failure drill. It intentionally stops before routing/pointer changes. Verify the active revision and existing data are unchanged. Then rerun without `--fail-after`.

The initial original root site can be restored by privately restoring the saved original `.htaccess` through an atomic FTP rename; this is a one-time routing rollback, not a SQL restore. Ordinary rollbacks use retained release SHAs. Do not delete old releases until you have intentionally retired their rollback window.

## Verification record

Actual publication and rollback results are recorded in `output/verification/` locally and summarised in `DEPLOYMENT.md`. Never interpret the existence of this guide or an archive as deployment evidence.
