<?php

use Reflex\Catalog\PassTags;
use Reflex\Catalog\Tracks;

/** @var string $content */
/** @var string $page */
/** @var ?string $activeTrack */
/** @var ?string $section */

$caption = $activeTrack ? Tracks::LABEL[$activeTrack] : "\u{00A0}";
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mental Math Trainer</title>
    <link rel="icon" href="data:," />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&family=Fragment+Mono&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;1,9..144,500&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="<?= e(asset_url('/css/app.css')) ?>" />
    <script>
      (function () {
        try {
          var peek = sessionStorage.getItem("reflex_core_session_peek_v1") === "1";
          if (peek) document.documentElement.classList.add("peek-on");
            var raw = localStorage.getItem("reflex_core_progress_v1");
          var parsed = raw ? JSON.parse(raw) : null;
          var milestones = (parsed && parsed.milestones) || {
            "E4.M1": "active",
            "E4.M2": "locked",
            "E4.M3": "locked",
            "E4.M0": "locked",
            "E5.M2": "locked",
            "op-feasibility": "active",
            "op-unit-econ": "locked",
            "op-runway": "locked",
            "op-growth": "locked",
          };
          if ((milestones["E4.M0"] || "") === "complete") {
            document.documentElement.classList.add("cases-unlocked");
          }
          Object.keys(milestones).forEach(function (id) {
            if (milestones[id] && milestones[id] !== "locked") {
              document.documentElement.classList.add("ms-" + id.replace(/\./g, "-") + "-open");
            }
          });
          window.__reflexBoot = { peek: peek, milestones: milestones, parsed: parsed };
          window.__reflexBase = <?= json_encode(route_base(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) ?>;
          window.__reflexUsesQueryRoutes = true;
        } catch (err) {
          window.__reflexBoot = { peek: false, milestones: { "E4.M1": "active" }, parsed: null };
          window.__reflexBase = <?= json_encode(route_base(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) ?>;
          window.__reflexUsesQueryRoutes = true;
          document.documentElement.classList.add("ms-E4-M1-open");
        }
      })();
    </script>
  </head>
  <body>
    <div class="shell" data-page="<?= e($page) ?>">
      <header class="masthead">
        <div class="app">
          <a href="<?= e(url('/')) ?>" class="brand">
            <p class="eyebrow">REFLEX_CORE</p>
            <h1>Mental Math Trainer</h1>
          </a>
          <p class="lede">
            Recognize number shapes, then calculate on the fly. Five minutes. No
            calculator.
          </p>
        </div>
      </header>
      <div class="site-nav__sentinel" aria-hidden="true"></div>
      <nav
        class="site-nav"
        aria-label="Primary"
        data-stuck="false"
        data-caption="<?= $activeTrack ? 'true' : 'false' ?>"
      >
        <div class="site-nav__inner">
          <ul class="site-nav__row">
            <li>
              <a href="<?= e(url('/track-a')) ?>"<?= $activeTrack === 'quick' ? ' aria-current="page" class="is-current"' : '' ?> data-track="quick">Track A</a>
            </li>
            <li>
              <a href="<?= e(url('/track-b')) ?>"<?= $activeTrack === 'stakeholder' ? ' aria-current="page" class="is-current"' : '' ?> data-track="stakeholder">Track B</a>
            </li>
            <li><a<?= ($section ?? null) === 'toolbox' ? ' aria-current="page"' : '' ?> href="<?= e(url('/toolbox')) ?>"<?= ($section ?? null) === 'toolbox' ? ' class="is-current"' : '' ?>>Toolbox</a></li>
            <li><a href="<?= e(url('/drills')) ?>"<?= ($section ?? null) === 'drills' ? ' aria-current="page" class="is-current"' : '' ?>>Drills</a></li>
            <li><a href="<?= e(url('/cases')) ?>"<?= ($section ?? null) === 'cases' ? ' aria-current="page" class="is-current"' : '' ?>>Cases</a></li>
            <li><a href="<?= e(url('/scenarios')) ?>"<?= ($section ?? null) === 'scenarios' ? ' aria-current="page" class="is-current"' : '' ?>>Scenarios</a></li>
            <li><a href="<?= e(url('/games')) ?>"<?= ($section ?? null) === 'games' ? ' aria-current="page" class="is-current"' : '' ?>>Games</a></li>
            <li><a href="<?= e(url('/diary')) ?>"<?= ($section ?? null) === 'diary' ? ' aria-current="page" class="is-current"' : '' ?>>Diary</a></li>
          </ul>
          <p class="site-nav__caption" data-visible="<?= $activeTrack ? 'true' : 'false' ?>" aria-live="polite">
            <span class="site-nav__caption-text"><?= $activeTrack ? e(Tracks::LABEL[$activeTrack]) : '&nbsp;' ?></span>
          </p>
        </div>
      </nav>
      <main class="app app--body" data-page="<?= e($page) ?>"<?= !empty($section) ? ' data-section="' . e($section) . '"' : '' ?>>
        <?= $content ?>
      </main>
    </div>
    <?= json_script('pass-tags-catalog', PassTags::TAGS) ?>
    <?= json_script('track-labels', Tracks::LABEL) ?>
    <script src="<?= e(asset_url('/js/harness-ai.js')) ?>" defer data-app-id="trainer/mental-math" data-role="complete" data-input="the guides, drills and conversation cases for both tracks, with step-by-step coaching sessions" data-folder="<?= e(basename(dirname(__DIR__, 2))) ?>" data-app="Mental Math Trainer" data-theme="dark" data-accent="#f6a04d" data-ask="<?= e('Ask it to add a step-by-step coaching session for a guide with the `add-coaching-session` skill (`.agents/skills/`), or to read and edit the guides, drills, and cases. Reload to see the change.') ?>"></script>
    <?= json_script('rt-catalog', \Reflex\Retention::catalog()) ?>
    <script src="<?= e(asset_url('/js/retention-core.js')) ?>"></script>
    <script type="module" src="<?= e(asset_url('/js/main.js')) ?>"></script>
  </body>
</html>
