/**
 * Mental Math Trainer — learning retention (weng/.agents/skills/learning-retention).
 * Units share the existing resource keys: guide:<slug> (lesson, Mark complete),
 * drill:<group> (quiz, completes on a finished run at 80%+), case:<id> (quiz, completes on a correct answer),
 * scenario:<id> and game:<slug> (practice). Every item page has a visible Mark complete button.
 * Opening or scrolling never completes anything. State: reflex_core_progress_v1 → retention.
 */
import { appUrl, loadProgress, saveProgress } from "./progress.js";

const C = window.RetentionCore;
const OPTS = { pace: { lessonsPerDay: 1, quizzesPerDay: 1 }, reminderTime: "09:00" };
const PASS = 0.8;
const LABELS = { lesson: "guide", lessons: "guides", quiz: "practice item", quizzes: "practice items" };
let CAT = { guideUnits: [], drillUnits: [], caseUnits: [], scenarioUnits: [], gameUnits: [] };
try {
  CAT = JSON.parse(document.getElementById("rt-catalog")?.textContent || "{}");
} catch {
  /* keep empty */
}
const UNITS = {};
[...(CAT.guideUnits || []), ...(CAT.drillUnits || []), ...(CAT.caseUnits || []), ...(CAT.scenarioUnits || []), ...(CAT.gameUnits || [])].forEach((u) => {
  UNITS[u.id] = u;
});

function get() {
  return C.normalize(loadProgress().retention, OPTS);
}
function save(r) {
  const s = loadProgress();
  s.retention = r;
  saveProgress(s);
}
export function unitHref(id) {
  const [kind, slug] = id.split(":");
  if (kind === "guide") return appUrl(`/guides/${slug}`);
  if (kind === "drill") return appUrl(`/drills/${slug}`);
  if (kind === "case") return appUrl(`/cases/${slug}`);
  if (kind === "scenario") return appUrl(`/scenarios/${slug}`);
  if (kind === "game") return appUrl(`/games/${slug}`);
  return appUrl("/");
}
function unit(id) {
  const u = UNITS[id] || { id, title: id, path: [] };
  return { id, title: u.title, path: u.path || [], kind: id.startsWith("guide:") ? "lesson" : "quiz" };
}
function allUnits() {
  return Object.keys(UNITS).map(unit);
}
function guideOrder() {
  return (CAT.guideUnits || []).map((g) => g.id);
}
function modules(r) {
  const tracks = {};
  (CAT.guideUnits || []).forEach((g) => {
    (tracks[g.path[0]] = tracks[g.path[0]] || []).push(g.id);
  });
  return Object.keys(tracks).map((t) => {
    const ids = tracks[t];
    const done = ids.filter((id) => r.completions[id]).length;
    return { title: t.replace(/^[AB]\.\s*/, "Track " + t.charAt(0) + ": "), total: ids.length, done, remaining: ids.length - done };
  });
}
function afterComplete() {
  const r = get();
  const fresh = C.updateBadges(r, { modulesFinished: modules(r).filter((m) => m.total && !m.remaining).length });
  save(r);
  if (fresh.length) C.ui.banner(`Badge earned: ${fresh.map((b) => b.name).join(", ")}.`);
  itemBoxes.forEach((fn) => fn());
  if (C.ui.refreshChrome) C.ui.refreshChrome();
}

/** A visible Mark complete button at the end of every drill, case, scenario and game page. */
const itemBoxes = [];
const ITEM_LABEL = { drill: "Mark drill complete", case: "Mark case complete", scenario: "Mark scenario complete", game: "Mark game complete" };
function initItemPages() {
  const tagger = document.querySelector('main [data-resource-key].tags-row--page');
  const key = tagger?.getAttribute("data-resource-key");
  const kind = key ? key.split(":")[0] : "";
  if (!key || !ITEM_LABEL[kind] || !UNITS[key]) return;
  const main = tagger.closest("main");
  const box = document.createElement("section");
  box.id = "rt-complete";
  box.setAttribute("aria-label", kind.charAt(0).toUpperCase() + kind.slice(1) + " completion");
  main.appendChild(box);
  const draw = () => C.ui.renderMarkComplete(box, { get, save, unit: unit(key), label: ITEM_LABEL[kind], onComplete: afterComplete });
  itemBoxes.push(draw);
  draw();
}

function initGuidePage() {
  const tagger = document.querySelector('main[data-page="guide"] [data-resource-key^="guide:"]');
  const key = tagger?.getAttribute("data-resource-key");
  if (!key) return;
  const article = tagger.closest("article") || document.querySelector('main[data-page="guide"]');
  const box = document.createElement("section");
  box.id = "rt-complete";
  box.setAttribute("aria-label", "Guide completion");
  const coach = article.querySelector(".coach-cta");
  if (coach) article.insertBefore(box, coach);
  else article.appendChild(box);
  C.ui.renderMarkComplete(box, { get, save, unit: unit(key), label: "Mark guide complete", onComplete: afterComplete });
}
/** drill.js calls this when a run finishes. 80%+ completes the drill group; less does not. */
function drillFinished(groupId, correct, total) {
  if (!total || correct / total + 1e-9 < PASS) return false;
  const r = get();
  C.complete(r, unit(`drill:${groupId}`), { source: "quiz", score: correct / total, perfect: correct === total });
  save(r);
  afterComplete();
  return true;
}
/** case.js calls this after grading. A correct (or close) answer completes the case. */
function caseAnswered(caseId, ok) {
  if (!ok) return false;
  const r = get();
  C.complete(r, unit(`case:${caseId}`), { source: "quiz", score: 1, perfect: true });
  save(r);
  afterComplete();
  return true;
}

/** Misses come back in 1, 3, then 7 days; reviews are the drill group or case page. */
function answer(questionId, unitId, ok) {
  const r = get();
  C.recordAnswer(r, { id: questionId, unitId, correct: !!ok, href: unitHref(unitId) });
  save(r);
}

function initHome() {
  const dash = document.querySelector(".js-dashboard");
  if (!dash) return;
  const sec = document.createElement("section");
  sec.id = "rt-home";
  dash.parentNode.insertBefore(sec, dash.nextSibling);
  draw(sec);
}
function draw(sec) {
  C.ui.renderHome(sec, homeCfg());
}
/** Shared by the home panel, the corner progress panel and the welcome popover. */
function homeCfg() {
  const r = get();
  const nextId = C.nextUnit(r, guideOrder());
  const next = nextId ? UNITS[nextId] : null;
  const mods = modules(r);
  const due = HAS.review ? C.dueReviews(r) : [];
  let stale = [];
  if (HAS.recency) {
    const rec = C.categoryRecency(r, allUnits());
    stale = C.staleCategories(rec, 14).map((k) => ({ key: k, days: rec[k].ago.days }));
  }
  return {
    get,
    save,
    labels: LABELS,
    title: "Mental Math Trainer",
    theme: { surface: "var(--panel)", ink: "var(--text)", heading: "var(--heading)", muted: "var(--muted)", line: "var(--panel-edge)", accent: "var(--link)", accentInk: "var(--on-accent)", accentSoft: "color-mix(in oklch, var(--link) 18%, transparent)", radius: "var(--radius)", font: "var(--font-sans)" },
    highlight: { cards: "li[data-rt-unit]", idOf: function (li) { return li.getAttribute("data-rt-unit"); } },
    continueHref: next ? unitHref(nextId) : null,
    continueTitle: next ? next.title : "",
    modules: mods,
    dueReviews: due.length,
    reviewHref: due.length ? due[0].href || unitHref(due[0].unitId) : null,
    diaryHref: HAS.diary ? appUrl("/diary") : null,
    stale,
    badges: true,
    onReminder: () => {
      if (HAS.reminders) schedule();
    },
  };
}

function schedule() {
  const nextId = C.nextUnit(get(), guideOrder());
  C.ui.scheduleReminder({ get, save, title: "Mental Math Trainer", body: "Time for today\u2019s five minutes.", href: nextId ? unitHref(nextId) : appUrl("/") });
}

function initLists() {
  const lists = document.querySelectorAll("[data-filter-section]");
  if (!lists.length) return;
  C.ui.injectStyles();
  const r = get();
  const units = allUnits();
  const rec = C.categoryRecency(r, units);
  lists.forEach((root) => {
    root.querySelectorAll("li[data-resource-key]").forEach((li) => {
      const key = li.getAttribute("data-resource-key");
      if (UNITS[key]) li.setAttribute("data-rt-unit", key);
    });
    const first = root.querySelector("li[data-rt-unit]");
    const heading = root.querySelector("h2");
    if (first && heading) {
      const cat = (UNITS[first.getAttribute("data-rt-unit")].path || []).join(" > ");
      if (rec[cat]) heading.setAttribute("data-rt-cat", cat);
    }
    C.ui.decorate(root, r, rec);
  });
}

function initDiary() {
  const box = document.getElementById("rt-diary");
  if (!box) return;
  C.ui.renderDiary(box, { get, hrefFor: (id) => unitHref(id) });
}

const HAS = { review: true, reminders: true, recency: true, diary: true };
window.MentalRetention = { get: get, drillFinished: drillFinished, caseAnswered: caseAnswered, answer: answer };

export function initRetention() {
  if (!C) return;
  initGuidePage(); initItemPages(); initHome(); schedule(); initLists(); initDiary();
  if (C.ui.mountChrome) C.ui.mountChrome(homeCfg);
}
