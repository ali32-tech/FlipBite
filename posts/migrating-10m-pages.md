---
title: "Migrating 10M Pages: A Technical Post-Mortem"
date: "2026-04-02"
updated: "2026-12-06"
category: "Technical"
excerpt: "A phased migration framework for enterprise Next.js applications, built to protect organic traffic."
author: "Alex Mercer"
author_role: "Lead Search Architect"
key_points: ["Phase 1: crawl both the legacy and the new site to confirm every URL, redirect and canonical has a 1:1 mapping before launch.", "Phase 2: shift traffic in 10% increments over two weeks, monitoring indexation rate and crawl budget at each stage.", "Phase 3: use server logs to confirm Googlebot crawls the new URL structure at the expected rate, with no spikes in 404s or soft-404s.", "Compare post-launch traffic against a 90-day rolling average. Results will differ from site to site."]
featured: false
---

Migrating a 10-million-page site while protecting organic traffic is one of the hardest technical problems in SEO engineering. Here's the framework we used.

## Phase 1: Full crawl parity

Before touching production, we crawled both the legacy and new site to confirm every URL, redirect, and canonical had a 1:1 mapping. Any mismatch was flagged and resolved before launch.

## Phase 2: Staged rollout

Rather than a single cutover, we shifted traffic in 10% increments over two weeks, monitoring indexation rate and crawl budget consumption at each stage.

## Phase 3: Log file verification

Server log analysis confirmed Googlebot was crawling the new URL structure at the expected rate, with no unexpected spikes in 404s or soft-404s.

The goal of every phase was to keep organic traffic stable. We compared post-launch traffic against a 90-day rolling average, and results will differ from site to site depending on content, redirects and crawl budget.
