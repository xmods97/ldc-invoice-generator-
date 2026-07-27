# Modular document architecture plan

Status: first-pass audit and safe migration plan.

Current baseline:

- Repository: `https://github.com/xmods97/ldc-invoice-generator-`
- Current branch for planning: `refactor-modular-documents`
- Current manual plugin runtime version: `0.9.29`
- Current manual plugin must stay working exactly as it is now for the existing site.
- No production release is created from this plan.

## 1. Core rule

The current SD Land Development manual invoice builder remains intact. We continue developing the project toward a universal document system, but the existing site must not be forced into the new architecture automatically.

The target is one shared repository with:

- a reusable document core;
- a manual WordPress plugin ZIP for the existing workflow;
- a separate WooCommerce WordPress plugin ZIP for automatic proformas/invoices in GEWARD;
- no WooCommerce dependency loaded by the manual plugin.

## 2. Current implementation audit

### Document model

Current documents are mostly browser-shaped data objects produced by the manual builder UI. Items, totals, tax options, payment schedule, client fields, and project fields are stored as invoice JSON records.

There is no separate PHP domain model yet. That is acceptable for the current manual plugin, but WooCommerce automation needs a normalized server-side model.

### Manual interface

The manual builder is currently tied to:

- existing WordPress pages and links;
- shortcode-style rendering;
- private access key;
- frontend/admin builder UI;
- invoice archive;
- company settings;
- security check;
- backups and import/export.

This must remain backward compatible.

### PDF

There are two PDF paths:

- browser print/PDF based on the visual preview;
- email attachment PDF generated separately.

The current print path should not be broken while improving email PDF generation.

### Email

The manual plugin can send invoice emails with a PDF attachment. The email body should stay as message text only, while the invoice/proposal itself belongs in the attached PDF.

For WooCommerce, email needs event logging, resend history, and document status.

### Storage

Current saved invoices are stored in WordPress options. This works for a small manual archive, but WooCommerce needs database tables for safer search, status, logs, and high-volume records.

Existing records must not be deleted or rewritten without migration.

### Encryption

Current encryption protects saved invoice data inside the WordPress database and backups. It reduces risk if someone only reads database values.

It does not fully protect data from a person who has full server access, because WordPress code, salts/keys, database credentials, and plugin code are also available on the server.

### Backups

Current backup/export patterns are reusable, but WooCommerce needs scheduled backup policy, restore tests, and clear separation between encrypted internal backup and user-readable exports.

### GitHub updates

The current updater is built around one plugin package. Future architecture needs two independent ZIP assets and independent version numbers.

### US-hardcoded parts

Current plugin contains assumptions that are fine for the current US construction invoice:

- USD money formatting;
- US sales tax label;
- English invoice/proposal wording;
- license number label;
- Letter/A4 print behavior;
- construction-specific default text.

Universal core should not hardcode these rules.

### WooCommerce blockers

WooCommerce automation needs pieces that do not exist cleanly yet:

- normalized server-side document model;
- document status lifecycle;
- numbering locks;
- document/order relationship;
- customer/company billing snapshots;
- tax snapshot from WooCommerce order;
- event log;
- reliable server-side PDF generation;
- resend/download permissions.

## 3. Reusable components

These parts can be reused or adapted:

- private access key concept;
- nonce/capability checks;
- company settings concept;
- encryption service approach;
- protected backup approach;
- JSON import/export logic;
- Excel export idea;
- security check panel;
- GitHub updater pattern;
- email sending wrapper;
- current visual document layout knowledge;
- manual builder UX and archive workflow.

## 4. Components to split or rewrite

These should be split before adding WooCommerce:

- browser-only document shape;
- JS-only totals and tax calculation;
- duplicated PDF definitions;
- option-only document repository;
- mixed plugin bootstrap/controllers/templates;
- one-package updater;
- US-specific labels and tax assumptions;
- email without event log/status;
- release packaging.

## 5. Proposed repository structure

```text
ldc-invoice-generator/
  packages/
    core/
      src/
        Document/
          Document.php
          DocumentItem.php
          Party.php
          Money.php
          TaxLine.php
          Totals.php
        Services/
          TotalsCalculator.php
          NumberingService.php
          TemplateRenderer.php
          BackupService.php
          EncryptionService.php
          EventLogger.php
        Contracts/
          DocumentRepositoryInterface.php
          PdfRendererInterface.php
          MailerInterface.php
    wordpress/
      src/
        DatabaseInstaller.php
        WordPressDocumentRepository.php
        WordPressOptions.php
        WordPressMailer.php
        GitHubUpdater.php
        SecurityCheck.php
    manual/
      src/
        ManualPlugin.php
        LegacyOptionRepository.php
        LegacyDocumentMapper.php
        BuilderController.php
        ArchiveController.php
        SettingsController.php
    woocommerce/
      src/
        WooCommercePlugin.php
        OrderMapper.php
        OrderEvents.php
        PaymentEvents.php
        CustomerAccountDocuments.php
  plugins/
    ldc-documents-manual/
      ldc-documents-manual.php
      assets/
      templates/
    ldc-documents-woocommerce/
      ldc-documents-woocommerce.php
      assets/
      templates/
  build/
    make-manual-zip.php
    make-woocommerce-zip.php
  docs/
    modular-architecture.md
```

## 6. Core boundaries

The core may know about:

- document data;
- parties;
- line items;
- totals;
- taxes;
- numbering;
- document status;
- storage interfaces;
- PDF renderer interface;
- email interface;
- backup/encryption/event interfaces.

The core must not know about:

- WooCommerce classes;
- manual builder HTML;
- WordPress admin pages;
- site-specific logo or company data;
- JavaScript form state;
- production URLs.

## 7. Normalized document model

Target document fields:

- document ID;
- document type: quote, proforma, invoice, credit note later if needed;
- document number;
- issue date;
- due date;
- currency;
- language/locale;
- seller snapshot;
- customer snapshot;
- project/job metadata;
- source type: manual, WooCommerce order, import;
- source ID;
- line items;
- subtotal;
- discounts;
- tax lines;
- total;
- payment schedule;
- notes/terms;
- status;
- created/updated timestamps.

Target item fields:

- title;
- description;
- quantity;
- unit;
- unit price;
- discount;
- tax class/rate;
- subtotal;
- tax amount;
- total.

## 8. Manual adapter

The manual plugin should:

- keep current UI and URLs;
- read old records;
- save new records in either legacy or migrated format during transition;
- preserve private links;
- preserve company settings;
- preserve backups/import/export;
- preserve encryption;
- preserve current print behavior;
- not require WooCommerce.

## 9. WooCommerce adapter

The WooCommerce plugin should:

- require WooCommerce only in its own plugin;
- create proforma/invoice from WooCommerce orders;
- snapshot billing/shipping/company/tax data at document creation time;
- support manual resend;
- support customer/admin PDF download;
- log create/send/download/regenerate events;
- use its own numbering series;
- never load inside the manual plugin.

## 10. Storage plan

Future database tables:

```text
wp_ldc_documents
wp_ldc_document_items
wp_ldc_document_events
wp_ldc_document_files
wp_ldc_document_backups
```

Migration approach:

- keep existing option records untouched;
- add a read-through legacy mapper;
- provide manual migration button later;
- create migration backup before converting records;
- allow rollback before deleting legacy option data;
- do not auto-migrate on plugin update.

## 11. PDF strategy

Do not replace the working print path first.

Recommended next step:

1. Keep browser print PDF exactly for manual user preview.
2. Isolate email PDF generation behind `PdfRendererInterface`.
3. Make server/email PDF match the same template visually.
4. Add renderer only after testing on local and staging.

Renderer options to evaluate:

- pdfMake current approach;
- Dompdf;
- mPDF;
- Chromium/Playwright server renderer;
- external PDF service only if approved.

Decision criteria:

- works on normal WordPress hosting;
- stable page breaks;
- supports images/logo;
- supports table backgrounds;
- no blank pages;
- no WooCommerce dependency;
- safe file cleanup.

## 12. Safe migration plan

1. Tag the current manual state only after confirmation.
2. Work only on a feature branch.
3. Add docs and architecture first.
4. Extract small services one at a time.
5. Add compatibility wrappers around old data.
6. Keep old UI active while core is introduced.
7. Add tests around current manual behavior.
8. Add package build scripts after manual behavior is stable.
9. Create `ldc-documents-manual.zip` first.
10. Start WooCommerce plugin only after manual package is stable.

## 13. Testing plan

Manual plugin tests:

- builder opens by private link;
- new invoice opens with default state;
- archive opens and edits records;
- save/update works;
- import/export JSON works;
- Excel export works;
- backup download works;
- encrypted records remain readable;
- company settings remain readable;
- print/PDF preview is not blank;
- email sends only message body plus PDF attachment;
- public pages are not indexed.

Core tests:

- totals with and without tax;
- manual total mode;
- item total mode;
- multiple tax rates;
- empty items;
- rounding;
- numbering uniqueness;
- serialization/deserialization.

WooCommerce tests later:

- order created;
- proforma generated;
- invoice generated after payment/status;
- tax snapshot matches WooCommerce order;
- resend email works;
- customer download permissions work;
- admin download permissions work;
- event log records actions.

## 14. Release strategy

Manual release:

- ZIP asset: `ldc-documents-manual.zip`
- Purpose: current manual builder and archive.
- Dependency: WordPress only.
- Versioning: independent manual version.

WooCommerce release:

- ZIP asset: `ldc-documents-woocommerce.zip`
- Purpose: automatic proformas/invoices from WooCommerce orders.
- Dependency: WordPress + WooCommerce.
- Versioning: independent WooCommerce version.

The current production plugin should not auto-switch to the new package until we explicitly approve and test migration.

## 15. Main risks

- Breaking current manual builder while extracting shared code.
- Losing compatibility with encrypted legacy records.
- PDF renderer producing different page breaks.
- WooCommerce tax rules becoming too country-specific too early.
- Numbering conflicts under concurrent order events.
- Public repository accidentally receiving company/client data.
- Update package replacing the wrong plugin.

## 16. Questions before implementation

1. Should `manual-v1.0.0` point to current HEAD with runtime `0.9.29` plus README documentation?
2. Should the future plugin names be exactly `ldc-documents-manual` and `ldc-documents-woocommerce`, or use an Xmods-branded name?
3. For GEWARD, which country rules are required first: Poland VAT/proforma/faktura, US-style invoice, or both?
4. Should WooCommerce create a proforma immediately on order creation or only after a selected order status?
5. Should invoices be immutable after sending, with corrections handled by a separate corrected document?
6. Which PDF renderer is acceptable for the server environment?

## 17. Recommended implementation order

Phase 1:

- create stable manual baseline after confirmation;
- document architecture;
- add build/release separation plan.

Phase 2:

- extract encryption, backup, company settings, update checker into WordPress services;
- keep manual UI unchanged.

Phase 3:

- introduce normalized document model and mapper from legacy records;
- add unit tests for totals/tax/serialization.

Phase 4:

- isolate PDF renderer interface;
- keep print path separate;
- improve email PDF without breaking browser print.

Phase 5:

- create manual ZIP package.

Phase 6:

- create WooCommerce adapter package.

## 18. First-pass conclusion

The current plugin should be treated as the stable manual product. The universal system should be built around it, not over it. The safest path is to freeze the current manual behavior as a confirmed baseline, extract small shared services, and only then add WooCommerce as a separate plugin package.
