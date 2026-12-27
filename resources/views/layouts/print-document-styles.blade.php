    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', Arial, Helvetica, sans-serif;
            color: #0f172a;
            background: #eef2f6;
            font-size: 11.5px;
            line-height: 1.35;
        }

        .screen-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #1e293b;
            color: #fff;
            padding: 10px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            margin-bottom: 20px;
        }
        .screen-toolbar a, .screen-toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-print {
            background: #0f172a;
            color: #fff;
            border: 1px solid #334155;
        }
        .btn-print:hover {
            background: #000;
        }
        .btn-back {
            background: #334155;
            color: #e2e8f0;
        }
        .btn-back:hover {
            background: #475569;
        }

        .print-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 30px auto;
            padding: 10mm 12mm;
            background: #fff;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
            border: 1px solid #cbd5e1;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .brand-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 12px;
        }

        .brand-info h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            color: #c91c1c;
            letter-spacing: -0.02em;
            text-transform: uppercase;
        }
        .brand-info p {
            margin: 3px 0 0 0;
            font-size: 11px;
            color: #475569;
        }

        .brand-logo {
            max-width: 140px;
            max-height: 50px;
            object-fit: contain;
        }

        .doc-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1.5px solid #0f172a;
            padding: 4px 0 8px 0;
            margin-bottom: 12px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #0f172a;
        }
        .doc-status {
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 3px;
            background: #f8fafc;
            color: #065f46;
            border: 1px solid #065f46;
        }
        .doc-status.cancelled {
            background: #fff1f2;
            color: #9f1239;
            border-color: #9f1239;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 10px;
            margin-bottom: 14px;
        }
        .meta-box {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            background: #ffffff;
        }
        .meta-box-title {
            font-size: 10px;
            font-weight: 750;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 6px;
            letter-spacing: 0.04em;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 4px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 11px;
        }
        .meta-label { color: #64748b; }
        .meta-value { font-weight: 600; color: #0f172a; text-align: right; overflow-wrap: anywhere; min-width: 0; }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.items-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 10.5px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        table.items-table td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            font-size: 11px;
        }
        table.items-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-mono { font-variant-numeric: tabular-nums; }

        .summary-wrap {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        .summary-box {
            width: 300px;
            border: 1px solid #cbd5e1;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
        }
        .summary-row:last-child {
            border-bottom: none;
        }
        .summary-row.total-row {
            background: #f8fafc;
            color: #0f172a;
            border-top: 1.5px solid #0f172a;
            font-size: 12px;
            font-weight: 800;
        }

        .signatures-area {
            display: flex;
            justify-content: flex-end;
            margin-top: auto;
            padding-top: 20px;
            break-inside: avoid;
        }
        .sig-block {
            width: 190px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #334155;
            margin-bottom: 5px;
        }
        .sig-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #0f172a;
        }
        .sig-sub {
            font-size: 9px;
            color: #64748b;
        }

        .document-preview-page .brand-header,
        .document-preview-page .doc-title-bar,
        .document-preview-page .meta-row {
            gap: 8px;
        }
        .document-preview-page .brand-info,
        .document-preview-page .meta-box {
            min-width: 0;
            overflow-wrap: anywhere;
        }
        .document-preview-page .doc-title {
            margin: 0;
        }
        .document-preview-page .doc-status:not(.badge-soft-success) {
            color: #334155;
            border-color: #94a3b8;
        }
        .document-preview-page .doc-status.badge-soft-danger {
            color: #9f1239;
            border-color: #9f1239;
        }
        .document-preview-page .meta-row:last-child {
            margin-bottom: 0;
        }
        .document-preview-page .meta-label {
            flex-shrink: 0;
            max-width: 45%;
        }
        .document-preview-page .meta-box-title {
            margin-top: 0;
        }
        .document-preview-page .items-table td {
            overflow-wrap: anywhere;
            vertical-align: top;
        }
        .document-preview-page .items-table tr,
        .document-note {
            break-inside: avoid;
        }
        .document-section-title {
            margin: 0 0 6px;
            font-size: 12px;
        }
        .document-note {
            margin: 0 0 12px;
            color: #475569;
            overflow-wrap: anywhere;
        }
        .document-note ol {
            margin: 4px 0 0;
            padding-inline-start: 16px;
        }
        .document-preview-page .signatures-area {
            margin-top: 0;
        }
        .print-toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .print-sheet-compact .brand-logo {
            max-width: 106px;
        }
        .print-sheet-compact .brand-info h1 {
            font-size: 18px;
        }
        .print-sheet-compact .meta-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        @media screen and (max-width: 820px) {
            .print-sheet { width: calc(100% - 24px); min-height: auto; padding: 16px; }
            .screen-toolbar { flex-wrap: wrap; gap: 8px; }
            .meta-grid { grid-template-columns: 1fr; }
            .brand-logo { max-width: 100px; }
        }

        @media screen {
            /* The preview scales the paper. Keep the document at its paper proportions. */
            .document-preview-page .print-sheet {
                width: 100%;
                min-height: 297mm;
                padding: 10mm 12mm;
            }
            .document-preview-page .print-sheet-compact {
                min-height: 210mm;
                padding: 7mm;
            }
            .document-preview-page .meta-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media print {
            @page {
                size: {{ !empty($compactPrint) ? 'A5' : 'A4' }} portrait;
                margin: {{ !empty($compactPrint) ? '5mm' : '8mm 10mm' }};
            }
            body {
                background: #fff;
                color: #000;
                font-size: 11px;
            }
            .screen-toolbar { display: none !important; }
            .print-sheet {
                width: 100%;
                min-height: 281mm;
                margin: 0;
                padding: 0;
                border: none;
                box-shadow: none;
            }
            .document-preview-page .print-sheet {
                min-height: 0;
            }
            .document-preview-page .items-table tfoot {
                display: table-row-group;
            }
        }
    </style>
