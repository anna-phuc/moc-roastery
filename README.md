# Mộc Roastery

Specialty coffee shop – WooCommerce, Storefront child theme, custom blocks and a logic plugin.

Portfolio demo website – not a real business. All people and companies on the site are fictional.

- **Live static preview (Vercel):** _add the link after the first deploy_
- **Full case study, features and screenshots:** [sites/moc-roastery/README.md](sites/moc-roastery/README.md)

## What is in this repository

| Path | Content |
| --- | --- |
| `sites/moc-roastery/wp-content/themes/` | Child theme written for this site |
| `sites/moc-roastery/wp-content/plugins/` | Plugin(s) written for this site (data, blocks/widgets, forms, settings) |
| `sites/moc-roastery/seed/` | Idempotent WP-CLI seed that builds the whole site from scratch |
| `sites/moc-roastery/handoff/` | Plan, design, build log, QA and review reports of the AI agent team |
| `static/moc-roastery/` | Static export of the WordPress site, deployed to Vercel (Root Directory) |
| `scripts/`, `shared/` | Local tooling: install, serve, WP-CLI wrapper, static export |
| `qa/` | Playwright, axe and Lighthouse checks |

## Run it locally

Needs the PHP 8.2 + WP-CLI bundled with LocalWP (no Docker, no MySQL – SQLite).

```bash
bash scripts/setup-site.sh moc-roastery
bash scripts/serve.sh moc-roastery
```

Then rebuild the static copy with `cd sites/moc-roastery && bash ../../scripts/static-export.sh moc-roastery`.
