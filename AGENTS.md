# Agentic WP POC

Evan’s personal WordPress playground explores how AI can help an editor inside the block editor. The repository is [esundwick/wp-authoring](https://github.com/esundwick/wp-authoring). In earlier conversations Evan called it “authoring.” Ongoing work is on `main`. Check `git status --short --branch` and recent commits before starting; historical handoff snapshots may refer to older branches. Paths below are relative to the WordPress repository root.

## Product decisions worth carrying forward

- **Editorial Reviewer.** An editor requests feedback on links and newsletter callouts while working on a draft. The reviewer reads the current unsaved title and content after the first save. Feedback stays in the session, and editing the draft makes earlier findings stale. The editor decides what to change and when to publish. Start with `docs/editorial-reviewer-requirements.md` and `wp-content/plugins/editorial-reviewer/`.
- **AI routing.** The reviewer and supported native WordPress AI text tools default to OpenRouter’s free route. Administrators can enable a paid fallback or choose paid first with free fallback under **Settings → OpenRouter Routing**. A final provider failure is shown to the editor. For routing changes, start with `wp-content/plugins/editorial-reviewer/includes/ai-routing.php` and `openrouter-model.php` in the same directory. Routing settings and the paid-route credential are owned by `wp-content/plugins/ai-provider-for-openrouter/src/routing-settings.php`. That provider contains project-specific changes: review and preserve them when updating the upstream plugin. Image generation and speech use separate providers.
- **Internal Guides.** Editors can read and search guides and retain their normal post-editing permissions. Administrators manage guides through the block editor. One explicit Save makes a guide available inside the admin library. Autosaves support recovery. See `wp-content/plugins/internal-guides/README.md` for access rules and plugin-specific checks.

## Resuming work

For an existing local install, check whether the site is already available at `http://127.0.0.1:8080/wp-admin/`. The repository’s foreground launch command is `sh scripts/dev.sh`. On a fresh checkout, read `docs/technical/local-development.md` before running `sh scripts/setup-local.sh`. Local database contents, plugin activation, and provider credentials belong to the installation. Set the free-route key under **Settings → Connectors** and follow the routing link for the paid-route key and order.

For a quick editorial walkthrough, open the seeded draft **How a community garden takes root**, choose **Editorial Review → Review draft**, then edit a passage and check whether the feedback is marked stale. For native WordPress AI features, check which experiments are enabled on that install.

For verification, choose the checks in `docs/technical/verification-and-continuation.md` or the Internal Guides README for the feature you changed. The AI routing tests use controlled provider responses. To assess the editorial experience, also exercise the relevant interaction in a normal browser. Earlier checks left full browser acceptance of the reviewer open.
