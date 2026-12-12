# Changelog

All notable changes to this project will be documented in this file.

## [1.7.1] - 2026-12-10

### Security
- **Requests are tied to the activity they were authorised for.** The editor, player and report
  checked a capability on the activity the browser named, then acted on whatever item, progress
  record, course or user ids came with it. Now:
  - Copying, editing, deleting, exporting and reordering interactions, and the interaction form,
    only reach interactions of that activity, and new or imported interactions land in it.
  - Pasting interactions copies the stored originals, and needs edit rights in the activity
    they come from.
  - Progress, interaction data and logs are saved for the current user, in that activity and
    against its own course and grade item; acting for another user needs the edit report
    capability. Reading other users' logs needs the view report capability.
  - Report data, progress resets, completion data and XP overrides only reach records of that
    activity, and groups of its course.
  - Course defaults and settings are saved for the course of the page.

### Fixed
- Moodle 4.1 to 4.4 and PHP 7.4: the progress report's activity-wide log query and the cover
  page's due dates used functions those versions don't have.
- On a new site installed together with content type add-ons, the built-in interaction types
  started out disabled. Installing now enables every installed type, as the setting's default does.

## [1.6.1] - 2026-11-09

Requires **Interactive Video 2.4** or later.

### Added
- **Show start screen only:** A new appearance setting, available when distraction-free mode
  is off. Instead of the book, the activity page shows a cover: the title and poster with a
  Start, Resume or Review button and the learner's progress, the description, the learning
  outcomes with the learner's rating on each, and what to expect (due date, points and the
  completion conditions, with the ones met marked). The button opens the book in a popup that
  fills the browser window. The book loads only when the popup opens, and the activity view is
  recorded then. Closing the popup saves the learner's place and redraws the cover without
  reloading the page.

### Changed
- **Start screen:** The player's start screen, in default and distraction-free modes, is now
  the same cover. The description and the learning outcomes appear on it as the "Display as
  start screen" and start screen outcome settings say, and a returning learner still skips it
  when neither is shown.
  In the player the cover fills the start screen edge to edge, and in distraction-free dark
  mode it takes the player's colour instead of blending into the page.
- **Sound effects:** Flexbook plays Interactive Video's generated sound effects instead of
  loading its own audio files, and marking an interaction as not done plays its own sound.
- **Manage page:** The page now has a heading.

### Fixed
- **Start screen popup:** When completing the book unlocks other activities, closing the popup
  now reloads the page so they show.
- **Embedded control bar:** In the popup, the control bar sits beside an open chapter panel
  instead of running under it.
- **Dark mode:** The close chapter button, the title button and the completion toggle have the
  right colours.

## [1.6.0] - 2026-10-26

Requires **Interactive Video 2.2.0** or later.
### Changed
- UI improvements, especially for BS5 dark mode.

## [1.4.0] - 2026-09-22

Requires **Interactive Video 2.1.0** or later.

### Added
- **Outcome links survive copying safely:** An interaction copied or imported into a course
  keeps only the outcome links that course can honour, so a pack from another site cannot
  attach an interaction to an unrelated outcome. Backup and restore continue to remap links
  properly. Attaching an outcome to an activity now queues a rating pass, so learners who
  already have progress are rated without having to attempt the activity again.
- **Outcomes on the report:** A third setting adds an outcome column to the report, showing
  how many of the activity's outcomes each learner has been rated on. Selecting the column
  heading opens a summary of how the learners currently in the table are spread across each
  outcome's scale, and selecting a cell shows that learner's rating on every outcome with
  their result on each interaction feeding it. Both modals name the interactions each
  outcome is rated from. The heading also filters the table by rated or unrated, and the
  footer gives the share of learners rated. Outcome short names are shown in brackets
  throughout. The column costs one extra query for the whole report, whatever the
  number of learners.
- **Outcomes on the start and end screens:** Two new activity settings, in the Outcomes
  section of the activity form, list the outcomes attached to the activity and the learner's
  current rating on each. Where the description (start screen) or the end screen text is
  shown, the list follows it; otherwise the screen shows the list on its own. The list is
  redrawn as the learner completes interactions, so the end screen reflects what they just
  earned.
- **Outcome rating from interactions:** Same feature as Interactive Video 2.1.0. Every scored
  interaction form gains an "Outcomes" section when the site has outcomes enabled; ratings
  are computed from the learner's score (thresholds) or awarded as a fixed level on
  completion, averaged across the interactions feeding each outcome, and written to the
  activity's outcome grade items on every progress change. A mapping change queues a
  re-rating of existing progress. Mappings survive backup and restore.

## [1.2] - 2026-08-02

Requires **Interactive Video 1.9.3** or later.

### Added
- **Pro content type activation:** Establish a shared helper to activate/deactivate paid content types. You can use the paid plugins without activation until Interactive video 2.0 (September 2026).

### Improved
- **Content type manager:** A single modal to enable/disable installed content types and explore available content types.

## [1.1] - 2026-06-24

Requires **Interactive Video 1.9** or later.

### Added

- **Report — completion detail modal:** When you open a learner’s completion cell, the modal includes profile link (photo/name → Moodle profile in a new tab), **Previous / Next** buttons, and a position counter. Navigation follows the learners currently visible in the filtered/sorted report.
- **Report — XP override:** Teachers with report edit permission can change earned XP from that navigation bar. Overridden scores are **highlighted in the report table**; the learner’s **row total XP** and **gradebook grade** update automatically.
- **Manage Flexbook — Interaction defaults:** Course-level page (course navigation) lists saved per-interaction-type defaults and lets you delete individual defaults.
- **Editor — save course defaults:** Bulk toolbar action **Set as defaults for this course** saves the selected interaction’s settings as the default for that type in the course.
- **Editor — defaults on create:** Drag-and-drop and new interaction forms apply **course-saved defaults** (XP, completion, display options, etc.) when available.
- **Global interactions:** Interaction types configured as global (singleton) stay pinned at the top in the editor, are excluded from the learner navigation sequence and interaction counter, and are handled separately during playback.
- **Editor — import packs:** Drop a `.fbz` pack file onto the editor to import interactions.
- **Video segments:** On the segment replay screen, learners get a **Next** button (as well as Replay) to continue to the next interaction.

### Fixed

- **Chapters:** Global interactions are excluded when listing interactions inside a chapter, so chapter boundaries and progress counts stay correct.
- **Content bank drag-and-drop:** New items respect course defaults for completion settings instead of always forcing completion on.
- **Backup & restore:** Placeholder text in interaction items is decoded after restore (e.g. model viewer “go to interaction” links), so internal navigation works again.

### Improved

- **Report page** uses the shared completion-detail review flow (profile, pager, and XP editing in one modal).
- **Editor drag-and-drop uploads** support larger files with progress feedback, clearer error messages, and a type picker when the file type is ambiguous.

## 1.0.2 - 2026-06-16

### Added

- Embed preview from edit mode: Ctrl+click navigation targets open the interaction in player mode via `embed.php` inside the standard modal shell.
- `state.saveInteractionData({ force: true })` for immediate persistence when needed.

### Changed

- Removed control-bar interaction dot indicators; prev/next navigation and the chapter panel are the primary navigation affordances.
- Interaction counter excludes chapters and respects per-type visibility rules; hides when there is nothing to count.
- Control bar uses a balanced three-column layout with centered prev/next buttons.
- Updated clickability and visibility language strings to refer to the chapter panel instead of the control bar.
- Dropped the `interactionbar` appearance option from activity settings and site defaults.

### Fixed

- `formatContent` runs template JavaScript returned with the format-text fragment.
- Navigation timing: defer incomplete-interaction redirects until the current transition finishes; animate out before updating the counter.
- End-screen interaction counter shows the final position.
- Embed preview iframe sizing and embed-mode player height.
- RTL play-button centering and distraction-free chapter-panel layout in default mode.

## 1.0.1 - 2026-06-10

### Fixed

- Interaction item files were saved to `text1`/`text2`/`text3` file areas instead of `itext1`/`itext2`/`itext3`. Item embedded files belong in `itext*` (backup, copy, and delete already used those areas); `text*` file areas are reserved for learner log payloads. Updated compatible interaction plugins: `local_fbboard`, `local_ivggb`, `local_ivh5pupload`, `local_ivquiz`, and `local_ivvrtour`. Re-upload item files that were saved under the old areas if needed.

## 1.0 - 2026-06-08

First stable release.

### Added

- Instructions sidebar with editor-configurable content per interaction.
- Header actions kebab menu (share, fullscreen, chapter toggle, and related actions).
- Embed mode for displaying individual interactions (`embed.php`).
- Khmer language pack.

### Fixed

- Navigation regression when chapter interactions trigger recursive annotation navigation.
- Mustache validation for instructions toggle `aria-controls` (set dynamically in AMD).
- ESLint and Stylelint issues in AMD modules and `styles.css`.
