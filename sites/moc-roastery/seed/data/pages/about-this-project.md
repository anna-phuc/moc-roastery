---
key: page-about-this-project
title: About this project
slug: about-this-project
order: 11
description: How the Mộc Roastery demo shop was built – WooCommerce on a hand-coded Storefront child theme, with five custom features written from scratch.
---
Mộc Roastery is a portfolio project: a complete WooCommerce shop for a fictional specialty coffee roaster in Da Lat. The goal was to show real e-commerce work end to end – product data, variations, shipping zones, coupons, a lean checkout and branded emails – on a fast, accessible theme that was customized by hand rather than with a page builder.

## Stack

- WordPress with WooCommerce for products, cart, checkout, orders and emails.
- Storefront as the parent theme, with a child theme that overrides only the templates it needs and uses WooCommerce hooks for the rest.
- A small custom plugin for data and logic, so the features keep working if the theme changes.
- Self-hosted fonts, a single stylesheet and a few kilobytes of plain JavaScript; no page builder and no front-end framework.

## Five hand-coded parts

1. Roast level and flavor notes on every product card, read from global product attributes.
2. A free shipping progress bar in the cart that updates as the order grows.
3. A "Brew guide" tab on coffee products, filled from custom product fields.
4. Shop filters by origin, roast and brew method that work without JavaScript and update the grid without a page reload when it is available.
5. A best sellers shortcode that ranks products by real sales.

## What is real and what is not

The products, prices, shipping rules and coupons are configured exactly as a real shop would be, and orders can be placed in test mode. The business, address, people and reviews are fictional, and the product images are illustrations drawn for this project. Photos are from Unsplash.

## Time

The project was planned as 27 tasks of up to two hours each – planning, design, build, testing and review – about 40 to 50 hours of work in total.
