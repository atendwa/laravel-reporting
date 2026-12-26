---
title: The files
summary: Two PDF engines, one CSV writer, and a disk that must be local.
kind: feature
needs: [one-run]
---

```codebook
show: src/Services/FileGenerator.php#FileGenerator.fullPath
focus: ->path(
```

Both writers want a real path on this computer. So the disk must be **local**: with S3 a run fails. If the workers run on another machine than the website, both need the same folder.

## PDF

[MpdfPdfGenerator](src/Services/MpdfPdfGenerator.php#MpdfPdfGenerator) is the default and writes in pieces, so it manages long reports.
[DompdfPdfGenerator](src/Services/DompdfPdfGenerator.php#DompdfPdfGenerator) is the other. Neither is installed by this package: without one, the first PDF fails, not the installation.

Every value of `pdf_engine` other than `mpdf` means dompdf, a typing mistake too.

## Memory

A generator returns all rows at once, in one collection. The pieces only help while writing. For a very large report, select only the columns you need.

## Grouped reports

With "group rows by" and "group columns by" on the report, [CrossTabTransformer](src/Utilities/CrossTabTransformer.php#CrossTabTransformer) turns the rows into a table with totals.
The value it adds up is `total_amount`, unless the report names another column.
