{{-- Styles for the PDF header (logo + title) and the parties section, shared by invoice PDFs. --}}
<style>
    .doc-header { width: 100%; border-collapse: collapse; }
    .doc-header td { vertical-align: middle; }
    .doc-logo-cell { width: 50%; }
    .doc-title-cell { width: 50%; text-align: right; }
    .doc-title { font-size: 22px; font-weight: bold; letter-spacing: 1px; color: #001949; }
    .doc-meta { width: 100%; border-collapse: collapse; margin-top: 6px; }
    .doc-meta td { font-size: 10px; padding: 2px 0; text-align: right; }
    .doc-meta .doc-meta-label { color: #555; padding-right: 8px; width: 65%; }
    .doc-meta .doc-meta-value { font-weight: bold; white-space: nowrap; }

    .party-table { width: 100%; border-collapse: collapse; margin: 14px 0 6px; }
    .party-table td.party-cell { width: 48%; vertical-align: top; }
    .party-table td.party-gap { width: 4%; }
    .party-title { padding: 0 0 4px; font-size: 10px; font-weight: bold; text-transform: uppercase; color: #001949; }
    .party-body { padding: 0; font-size: 10px; line-height: 1.5; }
    .party-name { font-size: 11px; font-weight: bold; margin-bottom: 2px; }
    .party-label { color: #555; }
</style>
