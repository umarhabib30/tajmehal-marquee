@extends('layouts.admin')

@section('style')
    <style>
        :root {
            --pd-primary: #332881;
            --pd-primary-2: #4b3eb6;
            --pd-border: #e4e7f1;
            --pd-muted: #6b7280;
            --pd-pending: #b45309;
            --pd-soft: #f7f6fc;
        }

        .pending-dues-page {
            margin-top: -4px;
        }

        .pending-dues-page .pd-shell {
            border: 1px solid var(--pd-border);
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 8px 22px rgba(26, 20, 77, 0.07);
        }

        .pending-dues-page .pd-toolbar {
            background: linear-gradient(120deg, var(--pd-primary) 0%, var(--pd-primary-2) 100%);
            color: #fff;
            padding: 12px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .pending-dues-page .pd-title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.2;
        }

        .pending-dues-page .pd-subtitle {
            margin: 2px 0 0;
            font-size: 0.78rem;
            opacity: 0.88;
        }

        .pending-dues-page .pd-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .pending-dues-page .pd-action-btn {
            height: 34px;
            min-width: 86px;
            border-radius: 7px;
            font-weight: 600;
            font-size: 0.82rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 0 10px;
        }

        .pending-dues-page .pd-action-btn.btn-light {
            background: #fff;
            color: var(--pd-primary);
            border: 0;
        }

        .pending-dues-page .pd-action-btn.btn-ghost {
            background: rgba(255, 255, 255, 0.14);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.28);
        }

        .pending-dues-page .pd-summary {
            display: grid;
            grid-template-columns: 1.3fr 1.3fr 0.8fr;
            gap: 10px;
            padding: 12px;
            background: #fff;
            border-bottom: 1px solid var(--pd-border);
        }

        @media (max-width: 767px) {
            .pending-dues-page .pd-summary {
                grid-template-columns: 1fr;
            }
        }

        .pending-dues-page .pd-metric {
            border: 1px solid var(--pd-border);
            border-radius: 10px;
            background: #fff;
            padding: 12px 14px;
            min-height: 78px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .pending-dues-page .pd-metric.is-pending-card {
            background: #fff8f1;
            border-color: #f0d2a8;
        }

        .pending-dues-page .pd-metric.is-total-card {
            background: #f5f3ff;
            border-color: #d7d0f5;
        }

        .pending-dues-page .pd-metric-label {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: var(--pd-muted);
            margin-bottom: 4px;
        }

        .pending-dues-page .pd-metric-value {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--pd-primary);
            line-height: 1.15;
            word-break: break-word;
        }

        .pending-dues-page .pd-metric-value.is-pending {
            color: var(--pd-pending);
            font-size: 1.55rem;
        }

        .pending-dues-page .pd-filters {
            padding: 10px 12px;
            background: linear-gradient(180deg, #fcfbff 0%, #ffffff 100%);
            border-bottom: 1px solid var(--pd-border);
        }

        .pending-dues-page .pd-filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 8px;
        }

        .pending-dues-page .pd-field {
            flex: 1 1 110px;
            min-width: 110px;
        }

        .pending-dues-page .pd-field-actions {
            display: flex;
            gap: 6px;
            flex: 0 0 auto;
        }

        .pending-dues-page .filter-label {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            color: #4b5563;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 0.25rem;
        }

        .pending-dues-page .filter-control {
            height: 34px;
            border-radius: 7px;
            font-size: 0.86rem;
            padding: 0.25rem 0.55rem;
        }

        .pending-dues-page .filter-btn {
            height: 34px;
            min-width: 74px;
            border-radius: 7px;
            font-weight: 600;
            font-size: 0.82rem;
            padding: 0 10px;
        }

        .pending-dues-page .pd-table-wrap {
            padding: 0;
        }

        .pending-dues-page .table {
            margin: 0;
            font-size: 0.86rem;
        }

        .pending-dues-page .table th,
        .pending-dues-page .table td {
            padding: 0.45rem 0.55rem;
            vertical-align: middle;
            white-space: nowrap;
        }

        .pending-dues-page .table th {
            background: var(--pd-primary);
            color: #fff !important;
            font-weight: 600;
            font-size: 0.78rem;
            border-color: #2b226f;
        }

        .pending-dues-page .table tbody tr:nth-of-type(odd) {
            background: #faf9ff;
        }

        .pending-dues-page .table tfoot th {
            background: var(--pd-soft) !important;
            color: #1f2937 !important;
            border-top: 2px solid #d9d5f3;
            font-size: 0.84rem;
        }

        .pending-dues-page .pending-amount {
            font-weight: 700;
            color: var(--pd-pending);
        }

        .pending-dues-page .total-amount {
            font-weight: 600;
            color: #374151;
        }

        .pending-dues-page .customer-cell {
            white-space: normal;
            min-width: 120px;
            max-width: 180px;
            font-weight: 600;
            color: #1f2937;
        }

        .pending-dues-page .view-btn {
            width: 30px;
            height: 30px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            background: var(--pd-primary);
            border-color: var(--pd-primary);
        }

        .pending-dues-page .empty-state {
            padding: 28px 12px;
            color: var(--pd-muted);
        }

        .pending-dues-page .print-only,
        .pending-dues-page .print-table-totals {
            display: none;
        }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {
            html,
            body {
                width: 100% !important;
                min-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                color: #000 !important;
            }

            /* Hide admin chrome */
            .dashboard-header,
            .nav-left-sidebar,
            .footer,
            .dashboard-wrapper .footer,
            .pending-dues-page .no-print,
            .pending-dues-page .view-col,
            .pending-dues-page .pd-toolbar,
            .pending-dues-page .pd-summary,
            .pending-dues-page .pd-filters {
                display: none !important;
            }

            /* Expand all parent wrappers to full page width */
            .dashboard-wrapper,
            .dashboard-ecommerce,
            .dashboard-content,
            .container-fluid,
            .pending-dues-page,
            .pending-dues-page.row,
            .pending-dues-print-area,
            .pending-dues-page .col-12,
            .pending-dues-page .pd-shell,
            .pending-dues-page .pd-table-wrap,
            .pending-dues-page .table-responsive {
                display: block !important;
                position: static !important;
                float: none !important;
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                left: auto !important;
                right: auto !important;
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                overflow: visible !important;
                background: #fff !important;
            }

            .pending-dues-print-area {
                color: #000 !important;
            }

            .pending-dues-page .print-only {
                display: block !important;
                width: 100% !important;
                margin: 0 0 8px !important;
                padding: 0 0 8px !important;
                border-bottom: 1px solid #000 !important;
                color: #000 !important;
            }

            .pending-dues-page .print-title {
                margin: 0 0 6px !important;
                font-size: 14pt !important;
                font-weight: 700 !important;
                color: #000 !important;
            }

            .pending-dues-page .print-meta {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 2px 16px !important;
                width: 100% !important;
                font-size: 9pt !important;
                line-height: 1.35 !important;
                color: #000 !important;
                margin-bottom: 6px !important;
            }

            .pending-dues-page .print-totals {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 6px 12px !important;
                width: 100% !important;
                margin-top: 4px !important;
            }

            .pending-dues-page .print-total-box {
                border: 1px solid #000 !important;
                padding: 5px 7px !important;
            }

            .pending-dues-page .print-total-label {
                display: block !important;
                font-size: 8pt !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
            }

            .pending-dues-page .print-total-value {
                display: block !important;
                font-size: 12pt !important;
                font-weight: 700 !important;
                margin-top: 1px !important;
            }

            .pending-dues-page .table {
                width: 100% !important;
                max-width: 100% !important;
                border-collapse: collapse !important;
                table-layout: fixed !important;
                font-size: 9pt !important;
                color: #000 !important;
                background: #fff !important;
            }

            .pending-dues-page .table th,
            .pending-dues-page .table td {
                border: 1px solid #000 !important;
                background: #fff !important;
                color: #000 !important;
                padding: 4px 5px !important;
                vertical-align: top !important;
                white-space: normal !important;
                word-break: break-word !important;
            }

            .pending-dues-page .table thead th {
                font-weight: 700 !important;
                text-align: left !important;
            }

            .pending-dues-page .table thead {
                display: table-header-group !important;
            }

            /* Keep totals with table body so they print once at the end, not on every page */
            .pending-dues-page .table tfoot {
                display: none !important;
            }

            .pending-dues-page .print-table-totals {
                display: table !important;
                width: 100% !important;
                border-collapse: collapse !important;
                table-layout: fixed !important;
                margin-top: 0 !important;
                font-size: 9pt !important;
                page-break-inside: avoid !important;
            }

            .pending-dues-page .print-table-totals th,
            .pending-dues-page .print-table-totals td {
                border: 1px solid #000 !important;
                background: #fff !important;
                color: #000 !important;
                padding: 4px 5px !important;
                font-weight: 700 !important;
            }

            .pending-dues-page .table tbody tr,
            .pending-dues-page .table tfoot tr {
                background: #fff !important;
            }

            .pending-dues-page .customer-cell,
            .pending-dues-page .total-amount,
            .pending-dues-page .pending-amount {
                color: #000 !important;
                font-weight: 400 !important;
            }

            .pending-dues-page .col-num { width: 5% !important; }
            .pending-dues-page .col-customer { width: 22% !important; }
            .pending-dues-page .col-contact { width: 15% !important; }
            .pending-dues-page .col-event { width: 14% !important; }
            .pending-dues-page .col-date { width: 12% !important; }
            .pending-dues-page .col-total { width: 16% !important; }
            .pending-dues-page .col-pending { width: 16% !important; }
        }
    </style>
@endsection

@section('content')
    @php
        if ($year && $month) {
            $periodLabel = \Carbon\Carbon::create()->month($month)->format('F') . ' ' . $year;
        } elseif ($year) {
            $periodLabel = 'All months in ' . $year;
        } elseif ($month) {
            $periodLabel = \Carbon\Carbon::create()->month($month)->format('F') . ' (all years)';
        } else {
            $periodLabel = 'All time';
        }
        $monthPart = $month ? str_pad((string) $month, 2, '0', STR_PAD_LEFT) : 'all';
        $yearPart = $year ? (string) $year : 'all';
    @endphp

    <div class="row pending-dues-page">
        <div class="col-12 pending-dues-print-area">
            <div class="print-only">
                <h3 class="print-title">Pending Dues Report</h3>
                <div class="print-meta">
                    <div>Period: {{ $periodLabel }}</div>
                    <div>Generated: {{ now()->format('d-M-Y h:i A') }}</div>
                    <div>Bookings: {{ $bookings->count() }}</div>
                </div>
                <div class="print-totals">
                    <div class="print-total-box">
                        <span class="print-total-label">Total Pending</span>
                        <span class="print-total-value">Rs {{ number_format($totalPending, 0) }}</span>
                    </div>
                    <div class="print-total-box">
                        <span class="print-total-label">Booking Total</span>
                        <span class="print-total-value">Rs {{ number_format($totalBookingAmount, 0) }}</span>
                    </div>
                </div>
            </div>

            <div class="pd-shell">
                <div class="pd-toolbar no-print">
                    <div>
                        <h3 class="pd-title">Pending Dues</h3>
                        <p class="pd-subtitle mb-0">{{ $periodLabel }} · {{ $bookings->count() }} booking{{ $bookings->count() === 1 ? '' : 's' }}</p>
                    </div>
                    <div class="pd-actions">
                        <button type="button" class="btn pd-action-btn btn-ghost" onclick="window.print()">
                            <i class="fa fa-print"></i> Print
                        </button>
                        <button type="button" class="btn pd-action-btn btn-light" onclick="exportPendingDuesPdf()">
                            <i class="fa fa-file-pdf"></i> PDF
                        </button>
                    </div>
                </div>

                <div class="pd-summary no-print">
                    <div class="pd-metric is-pending-card">
                        <div class="pd-metric-label">Total Pending</div>
                        <div class="pd-metric-value is-pending">₨ {{ number_format($totalPending, 0) }}</div>
                    </div>
                    <div class="pd-metric is-total-card">
                        <div class="pd-metric-label">Booking Total</div>
                        <div class="pd-metric-value">₨ {{ number_format($totalBookingAmount, 0) }}</div>
                    </div>
                    <div class="pd-metric">
                        <div class="pd-metric-label">Bookings</div>
                        <div class="pd-metric-value">{{ $bookings->count() }}</div>
                    </div>
                </div>

                <div class="pd-filters no-print">
                    <form method="GET" action="{{ route('admin.booking.pending') }}" class="pd-filter-form">
                        <div class="pd-field">
                            <label class="filter-label" for="pending-month">Month</label>
                            <select id="pending-month" name="month" class="form-control filter-control">
                                <option value="">All Months</option>
                                @foreach (range(1, 12) as $m)
                                    <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::create()->month($m)->format('F') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pd-field">
                            <label class="filter-label" for="pending-year">Year</label>
                            <select id="pending-year" name="year" class="form-control filter-control">
                                <option value="">All Years</option>
                                @foreach (range(now()->year + 2, now()->year - 10) as $y)
                                    <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pd-field-actions">
                            <button type="submit" class="btn btn-primary filter-btn">
                                <i class="fa fa-search"></i> Apply
                            </button>
                            <a href="{{ route('admin.booking.pending') }}" class="btn btn-outline-secondary filter-btn">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>

                <div class="pd-table-wrap">
                    <div class="table-responsive">
                        <table id="pendingDuesTable" class="table table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th class="col-num" style="width: 44px;">#</th>
                                    <th class="col-customer">Customer</th>
                                    <th class="col-contact">Contact</th>
                                    <th class="col-event">Event</th>
                                    <th class="col-date">Date</th>
                                    <th class="col-total">Total</th>
                                    <th class="col-pending">Pending</th>
                                    <th class="view-col text-center" style="width: 56px;">View</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($bookings as $index => $booking)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td class="customer-cell">{{ $booking->customer->name ?? 'N/A' }}</td>
                                        <td>{{ $booking->customer->phone ?? ($booking->customer_phone ?? 'N/A') }}</td>
                                        <td>{{ $booking->event_type ?? 'N/A' }}</td>
                                        <td>{{ $booking->event_date ? \Carbon\Carbon::parse($booking->event_date)->format('d-M-Y') : 'N/A' }}</td>
                                        <td class="total-amount">₨ {{ number_format($booking->total_amount ?? 0, 0) }}</td>
                                        <td class="pending-amount">₨ {{ number_format($booking->pending_amount, 0) }}</td>
                                        <td class="view-col text-center">
                                            <a href="{{ route('admin.booking.show', $booking->id) }}"
                                                class="btn btn-sm btn-primary view-btn" title="View booking">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center empty-state">
                                            No pending dues found for the selected period.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($bookings->count())
                                <tfoot class="screen-only-totals">
                                    <tr>
                                        <th colspan="5" class="text-right">Totals</th>
                                        <th class="total-amount">₨ {{ number_format($totalBookingAmount, 0) }}</th>
                                        <th class="pending-amount">₨ {{ number_format($totalPending, 0) }}</th>
                                        <th class="view-col"></th>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>

                        @if ($bookings->count())
                            <table class="print-table-totals print-only">
                                <tr>
                                    <th class="col-num"></th>
                                    <th class="col-customer"></th>
                                    <th class="col-contact"></th>
                                    <th class="col-event"></th>
                                    <th class="col-date text-right">Totals</th>
                                    <th class="col-total">₨ {{ number_format($totalBookingAmount, 0) }}</th>
                                    <th class="col-pending">₨ {{ number_format($totalPending, 0) }}</th>
                                </tr>
                            </table>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
    <script>
        function exportPendingDuesPdf() {
            if (!window.jspdf || !window.jspdf.jsPDF || typeof window.jspdf.jsPDF !== 'function') {
                alert('PDF library failed to load. Please refresh and try again.');
                return;
            }

            const jsPDF = window.jspdf.jsPDF;
            const doc = new jsPDF('p', 'mm', 'a4');
            const pageWidth = doc.internal.pageSize.getWidth();
            const periodLabel = @json($periodLabel);
            const generatedAt = new Date().toLocaleString();

            doc.setTextColor(0, 0, 0);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(13);
            doc.text('Pending Dues Report', 10, 12);

            doc.setFont('helvetica', 'normal');
            doc.setFontSize(9);
            doc.text(`Period: ${periodLabel}`, 10, 18);
            doc.text(`Generated: ${generatedAt}`, pageWidth / 2, 18);
            doc.text(`Bookings: {{ $bookings->count() }}`, 10, 23);

            doc.setDrawColor(0, 0, 0);
            doc.setLineWidth(0.3);
            doc.rect(10, 26, (pageWidth - 24) / 2, 12);
            doc.rect(12 + (pageWidth - 24) / 2, 26, (pageWidth - 24) / 2, 12);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(8);
            doc.text('TOTAL PENDING', 13, 30);
            doc.text('BOOKING TOTAL', 15 + (pageWidth - 24) / 2, 30);
            doc.setFontSize(11);
            doc.text('Rs {{ number_format($totalPending, 0) }}', 13, 36);
            doc.text('Rs {{ number_format($totalBookingAmount, 0) }}', 15 + (pageWidth - 24) / 2, 36);
            doc.setLineWidth(0.3);
            doc.line(10, 40.5, pageWidth - 10, 40.5);

            const rows = [];
            @foreach ($bookings as $index => $booking)
                rows.push([
                    '{{ $index + 1 }}',
                    @json($booking->customer->name ?? 'N/A'),
                    @json($booking->customer->phone ?? ($booking->customer_phone ?? 'N/A')),
                    @json($booking->event_type ?? 'N/A'),
                    @json($booking->event_date ? \Carbon\Carbon::parse($booking->event_date)->format('d-M-Y') : 'N/A'),
                    '{{ number_format($booking->total_amount ?? 0, 0) }}',
                    '{{ number_format($booking->pending_amount, 0) }}'
                ]);
            @endforeach

            if (!rows.length) {
                rows.push(['-', 'No pending dues found', '-', '-', '-', '-', '-']);
            } else {
                rows.push([
                    '',
                    '',
                    '',
                    '',
                    'Totals',
                    '{{ number_format($totalBookingAmount, 0) }}',
                    '{{ number_format($totalPending, 0) }}'
                ]);
            }

            doc.autoTable({
                head: [['#', 'Customer', 'Contact', 'Event', 'Date', 'Total', 'Pending']],
                body: rows,
                startY: 43,
                theme: 'grid',
                styles: {
                    fontSize: 8,
                    cellPadding: 1.6,
                    textColor: [0, 0, 0],
                    lineColor: [0, 0, 0],
                    lineWidth: 0.2,
                    fillColor: [255, 255, 255],
                    overflow: 'linebreak'
                },
                headStyles: {
                    fillColor: [255, 255, 255],
                    textColor: [0, 0, 0],
                    fontStyle: 'bold',
                    lineColor: [0, 0, 0],
                    lineWidth: 0.25
                },
                bodyStyles: {
                    fillColor: [255, 255, 255]
                },
                alternateRowStyles: {
                    fillColor: [255, 255, 255]
                },
                columnStyles: {
                    0: { cellWidth: 10 },
                    1: { cellWidth: 42 },
                    2: { cellWidth: 28 },
                    3: { cellWidth: 26 },
                    4: { cellWidth: 24 },
                    5: { cellWidth: 28, halign: 'right' },
                    6: { cellWidth: 28, halign: 'right' }
                },
                margin: {
                    left: 10,
                    right: 10
                }
            });

            doc.save(@json('pending-dues-'.$yearPart.'-'.$monthPart.'.pdf'));
        }
    </script>
@endsection
