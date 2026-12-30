---
title: Media storage
description: Keep the images of your Sylius shop on the local disk or on an S3 bucket, per environment, without any code change.
sidebar:
  order: 6
---

Provided by `opencolibri/starter-core`.

A shop keeps its images on the disk of its web server, in `public/media`. When it runs on several servers, or on a host
whose disk does not persist, keep them on a bucket instead: AWS S3, or any storage that speaks its API (Scaleway,
OVHcloud, Cloudflare R2…). You choose per Symfony environment, and an environment you leave out stays on the
local disk.

## Choose the storage

With the [dev-kit](../dev-kit/index.md), in `starter.yaml`:

```yaml
media:
  storage:
    prod: s3        # dev and test stay local
```

```bash
castor dev-kit:apply
```

Or without it:

```bash
castor sylius:media:storage prod=s3
castor sylius:media:storage prod=s3 staging=s3
castor sylius:media:storage                      # every environment back to the local disk
```

The task installs `league/flysystem-aws-s3-v3`, declares the variables below in the `.env` of the application and
generates `config/packages/media_storage.yaml`: commit them. Run the task again rather than editing the generated file.
Going back to the local disk removes that file, and keeps the package and the variables.

It covers the images of Sylius (products, taxons, avatars), their thumbnails, and the library of the
[`media` plugin](../plugins/catalog.md), installed before or after.

## Configure the bucket

Set the values on the server, never in the repository:

```bash
MEDIA_S3_BUCKET=my-shop
MEDIA_S3_REGION=eu-west-3
MEDIA_S3_PUBLIC_URL=https://my-shop.s3.eu-west-3.amazonaws.com
MEDIA_S3_ACCESS_KEY=...
MEDIA_S3_SECRET_KEY=...
```

| Variable                                     | Value                                                                                       |
|----------------------------------------------|---------------------------------------------------------------------------------------------|
| `MEDIA_S3_BUCKET`                            | The name of the bucket                                                                      |
| `MEDIA_S3_REGION`                            | Its region (`us-east-1` by default)                                                         |
| `MEDIA_S3_PUBLIC_URL`                        | Where browsers read the bucket: its public URL, or the CDN in front of it                   |
| `MEDIA_S3_ENDPOINT`                          | The URL of the S3 API, for another provider than AWS                                        |
| `MEDIA_S3_PATH_STYLE`                        | `1` when the provider expects `endpoint/bucket` instead of `bucket.endpoint`                |
| `MEDIA_S3_ACCESS_KEY`, `MEDIA_S3_SECRET_KEY` | The credentials, allowed to read, write, list and delete the files of the bucket            |

Browsers read the thumbnails straight from the bucket: make `media/cache/` publicly readable, with a bucket policy or a
CDN. The task sets no public ACL on the files, as AWS disables ACLs on new buckets.

With another provider than AWS, also set the URL of its S3 API:

```bash
MEDIA_S3_ENDPOINT=https://s3.example.com
MEDIA_S3_REGION=my-region
MEDIA_S3_PATH_STYLE=1
MEDIA_S3_PUBLIC_URL=https://my-shop.example.com
```

## Move the existing images

The task does not copy the images already stored. The bucket mirrors `public/`, so copy them as they are:

```bash
aws s3 sync app/public/media s3://my-shop/media
```

## Limits

- The `media` plugin keeps its `/media/original/` and `/media/cache/` URLs: Symfony reads the files from the bucket and
  serves them, with a `Cache-Control: no-cache, private` header. On a busy shop, put a CDN in front of these paths, set
  to cache them despite that header.
- Files written straight into `public/media` stay on the disk: the documents of the `product_document` plugin
  (`public/media/documents`), the images of the `terms` contents (`public/media/terms`) and the static images of the
  [sales kit](../sales-kit/shops.md) (`public/media/shops`).
- The bucket needs an access key: the IAM role of an AWS server is not used.
