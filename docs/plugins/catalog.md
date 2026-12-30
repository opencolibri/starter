---
title: Catalog and content
description: CMS, media, SEO, sitemap, product bundles, documents and tier pricing plugins for your Sylius shop.
sidebar:
  order: 4
---

Pages, media, SEO, product bundles and quantity discounts around the catalog.
Add them with `castor sylius:add <plugin>` and remove them with `castor sylius:remove <plugin>` (see
[Add or remove plugins](index.md)).

| Plugin           | Description                                                                             | License |
|------------------|-----------------------------------------------------------------------------------------|---------|
| cms              | CMS plugin for Sylius applications, by Sylius                                           | `MIT`   |
| media            | Media management bundle for Symfony applications, by JoliCode                           | `MIT`   |
| product_bundle   | Product bundle for Sylius, by Sylius                                                    | `MIT`   |
| product_document | Documents (PDF, images...) attached to the products, by type, to download, by bitExpert | `MIT`   |
| seo              | SEO metadata, OpenGraph, noindex rules and rich snippets, by Dedi                       | `MIT`   |
| sitemap          | XML sitemap of the products, taxons and static pages, by Stefan Doorn                   | `MIT`   |
| tier_pricing     | Quantity discounts per product, for every customer (B2C), by Setono                     | `MIT`   |

`product_document` installs `bitexpert/sylius-product-document-plugin`: document types (datasheet, manual...) with
translated names and positions (**Catalog > Document types**), a **Documents** section on the admin product form to
attach files to a product by type, and their download links on the product page, for every visitor or for logged-in
customers only. It wires its interface and trait onto the `Product` entity, whose constructor initializes the documents.
The product page links to a download route, which serves a document restricted to customers only to a logged-in one,
but the files are uploaded in `public/media/documents`, under random names: whoever learns the path of a file can
download it without logging in. Its admin routes are prefixed with `/admin`, whatever the admin
path of the shop. The migrations the plugin ships are written for MySQL and never run: its tables are migrated by the
one generated on install. `sylius:remove product_document` drops the document types and the documents, and keeps the
uploaded files (`public/media/documents`).

`media` installs `jolicode/media-bundle`: a media library in the admin (**Contents > Media library**), from which the
images of the products, taxons and administrators are picked. Sylius and the themes keep rendering every image with
LiipImagine: the generated `src/Imagine/MediaLibraryDataManager.php` makes it read the library too, next to the images
uploaded before the plugin was added.

`seo` installs `dedi/sylius-seo-plugin`: metadata and OpenGraph for the channels, products, taxons and any shop URL
(**Marketing > SEO**), noindex rules, canonical and hreflang links, breadcrumb and product rich snippets, and Google
Analytics or Tag Manager per channel. It wires its interfaces and traits onto the `Product`, `ProductVariant`, `Taxon`
and `Channel` entities (the product and taxon descriptions and the first product image are the default metadata),
migrates its tables and columns, and overrides the shop layout
(`templates/bundles/SyliusShopBundle/shared/layout/base.html.twig`) for the SEO title: pages keep their own title when
no SEO content gives one.

`tier_pricing` installs `setono/sylius-tier-pricing-plugin` 2.x, the one for Sylius 2, still in alpha: a **Price
tiers** section on the admin product form, where each tier gives a percentage off from a quantity of the product in the
cart, optionally for one channel or one variant. The discount shows in the cart and the checkout, per unit, as a
promotion adjustment computed before taxes and shipping; the product page shows no tier. It is the B2C need, the same
tiers for every customer: tier prices per customer group or organization (B2B) are left to Sylius Plus. It wires its
interface and trait onto the `Product` entity, and the plugin ships no migration: its table is migrated by the one
generated on install.

`sitemap` installs `stefandoorn/sitemap-plugin`: `/sitemap.xml` redirects to `/sitemap_index.xml`, which links one
sitemap per provider (products and taxons with their hreflang alternates and images, the homepage and the contact
page). It adds no table: its contrib recipe registers the bundle and imports its config and routes. The sitemaps are
files, generated per channel in `var/sitemap` by the install, then by `bin/console sylius:sitemap:generate`: run it on
a schedule (once a day, say) in production, so new products show up. Their URLs take the channel hostname, and the
scheme of `DEFAULT_URI` (`http://localhost` in `.env`): set it to your `https://` URL in production, or the sitemaps
list `http://` URLs. `sylius:remove sitemap` also deletes the generated files.
