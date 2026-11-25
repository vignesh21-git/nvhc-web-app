# Self-hosted fonts: provenance and licences (safeguard S-3)

Verified 25 Nov 2026 before download. Both families are licensed under the **SIL Open Font License 1.1**. Redistribution and self-hosting are permitted, provided the licence text is included (`OFL-*.txt`, next to the font files). No font is loaded from a third-party CDN at runtime.

| File | Family / weights | Source | Version | SHA-256 |
|---|---|---|---|---|
| `plus-jakarta-sans-latin-wght.woff2` (27 KB) | Plus Jakarta Sans, variable 600–800, Latin subset (covers Spanish: á é í ó ú ñ ü ¿ ¡) | Google Fonts build of the upstream repo, downloaded once from `fonts.gstatic.com/s/plusjakartasans/v12/` (Google Fonts `ofl/plusjakartasans`, upstream commit `163c006`). The upstream release 2.7.1 has no WOFF2. | Google Fonts v12 / upstream 2.7.1 | `153fc85b70298beeb1d61a5f723331649e7f23bb77302a66e61cb3e2fbdb5e79` |
| `public-sans-regular.woff2` (33 KB) | Public Sans 400 | Official upstream release `uswds/public-sans` v2.001, `fonts/webfonts/PublicSans-Regular.woff2` | 2.001 | `f3931c3c3ec5301043634ac8f39bcfa7b30d29181864f2fd0c3e6796feacc471` |
| `public-sans-bold.woff2` (34 KB) | Public Sans 700 (also serves 600) | Same release, `PublicSans-Bold.woff2` | 2.001 | `908322301d5d82f217d2819708c41e097528276b9e7296e0f7388c3a4e320c8c` |

**Upstream licences:**
- Plus Jakarta Sans: `tokotype/PlusJakartaSans` (GitHub licence: OFL-1.1). Copyright 2020 The Plus Jakarta Sans Project Authors.
- Public Sans: `uswds/public-sans`. Its `LICENSE.md` says to use it under OFL 1.1. GSA's modifications are CC0 and the combined work follows OFL. Copyright 2015 The Public Sans Project Authors.

**Release archives:**
- `PlusJakartaSans-2.7.1.zip`, SHA-256 `4bfc5cdf97d750423bb3d1d40ed8e529bc92288924d9c65e18ff486acefac66c`
- `public-sans-v2.001.zip`, SHA-256 `88cacdf7cd03b31af8f1f83e1f51e0eb5a6052565a6c014c90c385f1ff2d13a5`

Both are kept outside git in `tools/fonts-src/`.

**Disclosure** [R 8]: two OFL webfonts, no subscription, no licence fee. The choice of typeface is provisional (DS-3) until NVHC approves it.
