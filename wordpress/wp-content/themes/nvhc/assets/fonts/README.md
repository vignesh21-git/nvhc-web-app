# Self-hosted fonts: provenance and licences (safeguard S-3)

Design System V3 (27 Nov 2026). Both families are licensed under the **SIL Open Font License 1.1**, verified before download. Redistribution and self-hosting are permitted, provided the licence text is included (`OFL-*.txt`, next to the font files). No font is loaded from a third-party CDN at runtime. Elementor kit typography is deliberately left unset so that Elementor does not request these families from Google Fonts.

| File | Family / weights | Source | Version | SHA-256 |
|---|---|---|---|---|
| `newsreader-latin-wght-opsz.woff2` (132 KB) | Newsreader roman, variable weight 300–700 + optical size, Latin subset (covers Spanish: á é í ó ú ñ ü ¿ ¡) | Google Fonts build of the upstream repo, downloaded once from `fonts.gstatic.com/s/newsreader/v26/` (Google Fonts `ofl/newsreader`) | Google Fonts v26 | `6e4f2958c3a7c4a80acde4e5a679abe7e01bc1e30b92be3c7a8b696ef401d101` |
| `newsreader-latin-italic-wght-opsz.woff2` (147 KB) | Newsreader italic, same axes and subset | Same, `v26` italic | Google Fonts v26 | `5dfcd10d24af8c82927ba57f7983dd997f7b200594c09c35a1b1ed9fc4597506` |
| `public-sans-regular.woff2` (33 KB) | Public Sans 400 | Official upstream release `uswds/public-sans` v2.001, `fonts/webfonts/PublicSans-Regular.woff2` | 2.001 | `f3931c3c3ec5301043634ac8f39bcfa7b30d29181864f2fd0c3e6796feacc471` |
| `public-sans-bold.woff2` (34 KB) | Public Sans 700 (also serves 600) | Same release, `PublicSans-Bold.woff2` | 2.001 | `908322301d5d82f217d2819708c41e097528276b9e7296e0f7388c3a4e320c8c` |

**Upstream licences:**
- Newsreader: `productiontype/Newsreader` (GitHub licence: OFL-1.1). Copyright 2020 The Newsreader Project Authors. Licence text: `OFL-Newsreader.txt`.
- Public Sans: `uswds/public-sans`. Its `LICENSE.md` says to use it under OFL 1.1. GSA's modifications are CC0 and the combined work follows OFL. Copyright 2015 The Public Sans Project Authors.

**Loading:**
- Newsreader roman and Public Sans regular are preloaded on every page.
- The Newsreader italic is preloaded on the front page only, where the hero headline uses it.
- Newsreader uses `font-display: optional` and Public Sans uses `swap`. This keeps layout shift (CLS) within budget.

**Retired:** Plus Jakarta Sans, used in V2, was removed from the theme on 27 Nov 2026. The files and the `PlusJakartaSans-2.7.1.zip` archive are kept outside git in `tools/fonts-retired/` and `tools/fonts-src/`. V2's provenance record is in git history.

**Release archives:** `public-sans-v2.001.zip`, SHA-256 `88cacdf7cd03b31af8f1f83e1f51e0eb5a6052565a6c014c90c385f1ff2d13a5`, kept outside git in `tools/fonts-src/` with the Newsreader download list (`newsreader-urls.txt`).

**Disclosure** [R 8]: two OFL webfonts, no subscription, no licence fee. The choice of typeface is provisional (DS-3) until NVHC approves it.
