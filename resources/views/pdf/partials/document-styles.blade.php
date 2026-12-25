{{-- Styles for the PDF header (logo + title) and the parties section, shared by invoice PDFs. --}}
<style>
    /* Header: [logo | company details]  ……  [TITLE / number, date…] */
    .doc-header { width: 100%; border-collapse: collapse; }
    .doc-header > tr > td, .doc-header td.doc-brand, .doc-header td.doc-title-cell { vertical-align: top; }
    .doc-brand { width: 58%; }
    .doc-brand-table { border-collapse: collapse; }
    .doc-brand-logo { width: 115px; vertical-align: middle; padding-right: 12px; }
    .doc-brand-info { vertical-align: middle; border-left: 2px solid #001949; padding-left: 12px; }
    .company-info { font-size: 9px; line-height: 1.5; color: #374151; }
    .company-info-name { font-size: 12px; font-weight: bold; color: #001949; margin-bottom: 2px; }
    .doc-title-cell { width: 42%; text-align: right; }
    .doc-title { font-size: 20px; font-weight: bold; letter-spacing: 1.5px; color: #001949; padding-top: 4px; }
    .doc-meta { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .doc-meta td { font-size: 10px; padding: 2px 0; text-align: right; }
    .doc-meta .doc-meta-label { color: #6b7280; padding-right: 10px; width: 60%; }
    .doc-meta .doc-meta-value { font-weight: bold; color: #111827; white-space: nowrap; }
    .doc-header-rule { height: 3px; background: #001949; margin-top: 12px; }

    /* Notes line above the signature box (only when the document has notes) */
    .doc-notes { margin-top: 10px; font-size: 10px; line-height: 1.5; }
    .doc-notes-label { font-weight: bold; color: #001949; }

    /* Closing note at the end of a document (e.g. the electronic-invoice note) */
    .doc-closing-note { margin-top: 12px; padding: 8px 10px; border: 1px solid #999; font-size: 10px; font-weight: bold; text-align: center; }

    .party-table { width: 100%; border-collapse: collapse; margin: 14px 0 6px; }
    .party-table td.party-cell { width: 48%; vertical-align: top; }
    .party-table td.party-gap { width: 4%; }
    .party-title { padding: 0 0 4px; font-size: 10px; font-weight: bold; text-transform: uppercase; color: #001949; }
    .party-body { padding: 0; font-size: 10px; line-height: 1.5; }
    .party-name { font-size: 11px; font-weight: bold; margin-bottom: 2px; }
    .party-label { color: #555; }
</style>
