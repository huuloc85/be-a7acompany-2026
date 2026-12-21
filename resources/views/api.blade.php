<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>Theo dõi API · A7A</title>
        <style>
            * {
                box-sizing: border-box;
            }
            :root {
                --ink: #132a39;
                --muted: #586d7c;
                --line: #dce4e9;
                --accent: #006b65;
                --red: #b82940;
            }
            body {
                margin: 0;
                background: #f3f6f8;
                color: var(--ink);
                font:
                    14px/1.45 system-ui,
                    sans-serif;
                font-variant-numeric: tabular-nums;
            }
            main,
            nav {
                width: min(94%, 1440px);
                margin: auto;
            }
            header {
                background: #102b39;
                color: white;
            }
            nav,
            .bar,
            .filters,
            .tabs,
            .panel-title {
                display: flex;
                align-items: center;
                gap: 12px;
                flex-wrap: wrap;
            }
            nav {
                height: 60px;
            }
            nav strong {
                font-size: 19px;
                letter-spacing: -0.5px;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            nav span {
                border-left: 1px solid #53717b;
                padding-left: 14px;
                color: #deebed;
            }
            nav form {
                margin-left: auto;
            }
            button,
            input,
            select {
                font: inherit;
                color: inherit;
                border: 1px solid #ccd7df;
                background: white;
                border-radius: 7px;
                padding: 8px 12px;
            }
            button,
            select {
                cursor: pointer;
            }
            button {
                font-weight: 550;
            }
            button:hover {
                background: #edf5f5;
            }
            nav button {
                background: transparent;
                border-color: #52707e;
            }
            nav button:hover {
                background: #254656;
            }
            button:disabled {
                opacity: 0.6;
            }
            h1,
            h2,
            p {
                margin: 0;
            }
            h1 {
                font-size: 25px;
                letter-spacing: -0.7px;
            }
            h2 {
                font-size: 16px;
                letter-spacing: -0.25px;
            }
            p,
            small,
            #count,
            #sync {
                color: var(--muted);
                font-size: 13px;
            }
            .bar {
                margin: 24px 0 18px;
            }
            .bar > div {
                margin-right: auto;
            }
            #refresh {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .stats,
            .performance > div,
            section,
            dialog {
                border: 1px solid var(--line);
                border-radius: 12px;
                background: white;
            }
            .stats {
                display: grid;
                grid-template-columns: repeat(6, 1fr);
                padding: 18px 0;
            }
            article {
                padding: 0 20px;
                color: var(--muted);
                font-size: 13px;
            }
            article + article {
                border-left: 1px solid var(--line);
            }
            article b {
                display: block;
                font-size: 26px;
                color: var(--ink);
                margin-top: 4px;
                letter-spacing: -0.6px;
            }
            article:nth-child(5) b {
                color: var(--accent);
            }
            .performance {
                display: grid;
                grid-template-columns: 1.55fr 1fr;
                gap: 16px;
                margin: 16px 0;
            }
            .performance > div {
                padding: 18px 22px;
                min-width: 0;
            }
            .panel-title {
                justify-content: space-between;
            }
            .legend {
                font-size: 12px;
                color: var(--muted);
            }
            .legend i {
                display: inline-block;
                width: 9px;
                height: 9px;
                border-radius: 2px;
                background: #12867d;
                margin: 0 4px 0 10px;
            }
            .legend i:last-child,
            .column .errors {
                background: #df5260;
            }
            .chart {
                display: flex;
                height: 152px;
                align-items: end;
                gap: 2%;
                margin: 12px 0 24px;
                border-bottom: 1px solid var(--line);
                background: repeating-linear-gradient(to top, transparent 0 37px, #edf1f3 37px 38px);
            }
            .column {
                flex: 1;
                min-width: 0;
                text-align: center;
                position: relative;
                color: var(--muted);
                font-size: 12px;
            }
            .column i {
                display: block;
                background: #12867d;
                border-radius: 4px 4px 0 0;
            }
            .column .errors {
                position: absolute;
                bottom: 0;
                width: 100%;
                border-radius: 0;
            }
            .column time {
                position: absolute;
                left: 50%;
                transform: translateX(-50%);
                top: calc(100% + 7px);
            }
            .slow {
                border: 0;
                display: grid;
                width: 100%;
                grid-template-columns: minmax(0, 1fr) auto;
                gap: 5px 12px;
                padding: 9px 0 4px;
                text-align: left;
            }
            .slow code {
                white-space: nowrap;
                text-overflow: ellipsis;
                overflow: hidden;
            }
            .slow i {
                grid-column: 1/-1;
                height: 4px;
                background: #e9eff2;
                border-radius: 4px;
            }
            .slow span {
                display: block;
                height: 100%;
                background: #5476ab;
                border-radius: 4px;
            }
            section {
                overflow: hidden;
                margin-bottom: 36px;
            }
            .tabs {
                border-bottom: 1px solid var(--line);
                padding: 0 18px;
                gap: 20px;
            }
            .tabs button {
                border: 0;
                border-radius: 0;
                border-bottom: 3px solid transparent;
                padding: 14px 2px;
                color: var(--muted);
            }
            .tabs [aria-pressed='true'] {
                border-color: var(--accent);
                color: var(--accent);
            }
            .filters {
                padding: 14px 18px;
            }
            .filters input {
                flex: 1;
                min-width: 160px;
            }
            .scroll {
                max-height: 65vh;
                overflow: auto;
            }
            table {
                border-collapse: collapse;
                width: 100%;
                text-align: left;
                white-space: nowrap;
                font-size: 13px;
            }
            th,
            td {
                padding: 12px 16px;
                border-bottom: 1px solid #edf1f4;
            }
            th {
                background: #f7f9fb;
                color: #506475;
                position: sticky;
                top: 0;
                z-index: 1;
                font-weight: 600;
            }
            tbody tr:hover {
                background: #f4faf9;
            }
            .error-count,
            button.error-count {
                color: var(--red);
                font-weight: 650;
            }
            .num {
                text-align: right;
            }
            code {
                font:
                    12px/1.5 ui-monospace,
                    monospace;
            }
            .path {
                border: 0;
                padding: 0;
                background: transparent;
                color: #194d75;
            }
            .path:hover {
                text-decoration: underline;
            }
            em {
                font: 600 12px system-ui;
                padding: 4px 7px;
                border-radius: 5px;
                background: #eaf0ff;
                color: #2d58a1;
            }
            .GET,
            .ok {
                background: #e1f5ef;
                color: #066754;
            }
            .POST {
                background: #f1eaff;
                color: #644199;
            }
            .warning {
                background: #fff3dc;
                color: #8d4c00;
            }
            .bad,
            .DELETE {
                background: #ffeaed;
                color: var(--red);
            }
            #empty,
            .blank {
                text-align: center;
                padding: 46px 0;
            }
            dialog {
                width: min(92%, 380px);
                color: inherit;
                padding: 28px;
            }
            dialog h2 {
                font-size: 22px;
            }
            dialog label,
            dialog input,
            dialog button {
                display: block;
                width: 100%;
                margin-top: 14px;
            }
            dialog input {
                margin-top: 4px;
            }
            dialog button {
                background: var(--accent);
                color: white;
            }
            dialog button:hover {
                background: #00544e;
            }
            @media (max-width: 1100px) {
                .stats {
                    grid-template-columns: repeat(3, 1fr);
                    row-gap: 18px;
                }
                .performance {
                    grid-template-columns: 1fr;
                }
            }
            @media (max-width: 680px) {
                .stats {
                    grid-template-columns: repeat(2, 1fr);
                }
                article {
                    padding: 0 12px;
                }
                article b {
                    font-size: 22px;
                }
                .bar > div {
                    width: 100%;
                }
                .bar {
                    justify-content: space-between;
                }
                .performance > div {
                    padding: 14px;
                }
                .filters {
                    gap: 8px;
                    padding: 12px;
                }
                .filters input {
                    flex-basis: 100%;
                }
                .tabs {
                    gap: 12px;
                    font-size: 13px;
                    padding: 0 10px;
                }
                .column {
                    font-size: 10px;
                }
                .chart {
                    gap: 1%;
                }
                nav {
                    gap: 7px;
                }
                nav span {
                    padding-left: 8px;
                }
                td,
                th {
                    padding: 10px;
                }
                #count {
                    font-size: 12px;
                }
            }
            .report {
                margin: 16px 0;
                border: 1px solid var(--line);
                background: white;
                border-radius: 12px;
                overflow: hidden;
            }
            .report .panel-title {
                padding: 16px 20px;
            }
            .report .scroll {
                max-height: 420px;
            }
            .report td {
                vertical-align: top;
            }
            .report small {
                display: block;
                margin-top: 4px;
            }
            .report a {
                color: var(--accent);
                font-weight: 600;
            }
            .report tr.current {
                background: #e8f6f4;
            }
            .report .wrap {
                white-space: normal;
                min-width: 210px;
                overflow-wrap: anywhere;
            }
            .report code {
                white-space: normal;
                overflow-wrap: anywhere;
            }
            .report progress {
                accent-color: var(--red);
                display: block;
                width: 90px;
                height: 8px;
            }
            .report .note {
                padding: 12px 20px;
                border-top: 1px solid var(--line);
            }
            @media print {
                @page {
                    size: A4 landscape;
                    margin: 10mm;
                }
                header,
                .bar a,
                .bar form,
                .bar button,
                #sync,
                section {
                    display: none;
                }
                main {
                    width: 100%;
                }
                body {
                    background: white;
                }
                .report,
                .report .scroll {
                    max-height: none;
                    overflow: visible;
                }
                .report tr,
                .performance,
                .stats {
                    break-inside: avoid;
                }
                .report td,
                .report th,
                .report small,
                .report code {
                    font-size: 10px;
                    padding: 4px;
                    white-space: normal;
                }
                .stats {
                    grid-template-columns: repeat(6, 1fr);
                }
                .performance {
                    grid-template-columns: 1.5fr 1fr;
                }
                * {
                    print-color-adjust: exact;
                }
            }
        </style>
    </head>
    <body>
        @isset($routes)
            <header>
                <nav>
                    <strong>
                        <svg width="30" height="28" viewBox="0 0 30 28" aria-hidden="true">
                            <path
                                d="M1 15h6l5-11 6 20 5-12 3 3h3"
                                stroke="#59dec1"
                                stroke-width="3"
                                stroke-linejoin="round"
                                fill="none" />
                        </svg>
                        A7A
                    </strong>
                    <span>Quản lý API</span>
                    <form method="post" action="/monitor/logout">
                        @csrf
                        <button>Đăng xuất</button>
                    </form>
                </nav>
            </header>
            <main>
                <div class="bar">
                    <div>
                        <h1>Hiệu suất API</h1>
                        <p>
                            {{ date('d/m/Y', strtotime($date)) }} · Giờ Việt Nam ·
                            {{ $date === $today->toDateString() ? 'Tự cập nhật mỗi 5 giây' : 'Báo cáo theo ngày' }}
                        </p>
                    </div>
                    <form action="/" method="get">
                        <label>
                            Ngày
                            <input
                                type="date"
                                name="date"
                                min="{{ $oldest->toDateString() }}"
                                max="{{ $today->toDateString() }}"
                                value="{{ $date }}"
                                required />
                        </label>
                        <button>Xem</button>
                    </form>
                    <a href="/?date={{ $date }}&amp;export=errors" style="color: var(--accent); font-weight: 600">
                        Xuất lỗi CSV
                    </a>
                    <button onclick="window.print()">In báo cáo</button>
                    <span id="sync">Cập nhật lúc {{ now()->format('H:i:s') }}</span>
                    <button id="refresh">
                        <svg
                            width="16"
                            height="16"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true">
                            <path d="M20 10A8 8 0 1 0 19 16M20 4v6h-6" />
                        </svg>
                        Làm mới
                    </button>
                </div>
                <div id="overview" data-revision="{{ $revision }}">
                    <div class="stats">
                        <article>
                            Tổng số API
                            <b>{{ $routes->count() }}</b>
                        </article>

                        <article>
                            Lượt gọi
                            <b>{{ $total }}</b>
                        </article>
                        <article>
                            Phản hồi trung bình
                            <b>{{ $rows->isEmpty() ? '—' : round($report['ms'] / $total, 1).' ms' }}</b>
                        </article>
                        <article>
                            Phản hồi P95
                            <b title="95% lượt gọi có thời gian phản hồi không vượt quá mức này">
                                {{ $p95 === null ? '—' : round($p95, 1).' ms' }}
                            </b>
                        </article>
                        <article>
                            Tỷ lệ thành công
                            <b title="Tỷ lệ phản hồi HTTP 2xx">
                                {{ $rows->isEmpty() ? '—' : round(100 * $report['success'] / $total, 1).'%' }}
                            </b>
                        </article>
                        <article>
                            Lỗi 4xx / 5xx
                            <b class="{{ count($issues) ? 'error-count' : '' }}">
                                {{ $report['client'] }} /
                                {{ $report['server'] }}
                            </b>
                        </article>
                    </div>
                    <div class="performance">
                        <div>
                            <div class="panel-title">
                                <h2>Lưu lượng theo giờ</h2>
                                <span class="legend">
                                    <i></i>
                                    Không lỗi
                                    <i></i>
                                    Lỗi 4xx / 5xx
                                </span>
                            </div>
                            <p>Số lượt gọi ghi nhận trong ngày</p>
                            @php
                                $peak = max(array_column($traffic, 'total'));
                            @endphp

                            @if ($peak)
                                <div class="chart">
                                    @foreach ($traffic as $label => $point)
                                        <div
                                            class="column"
                                            title="{{ $label }}h · {{ $point['total'] }} lượt gọi · {{ $point['errors'] }} lỗi">
                                            {{ $point['total'] ?: '' }}
                                            <i style="height: {{ 128 * $point['total'] / $peak }}px"></i>
                                            <i
                                                class="errors"
                                                style="height: {{ 128 * $point['errors'] / $peak }}px"></i>
                                            @if ($loop->index % 4 === 1)
                                                <time>{{ $label }}h</time>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="blank">Chưa ghi nhận lượt gọi trong ngày này.</p>
                            @endif
                        </div>
                        <div>
                            <h2>API phản hồi chậm nhất</h2>
                            <p>Thời gian trung bình theo phương thức và đường dẫn</p>
                            @forelse ($slowest as $endpoint => $metrics)
                                <button class="slow" data-endpoint="{{ $endpoint }}">
                                    <code title="{{ $endpoint }}">{{ $endpoint }}</code>
                                    <b>{{ round($metrics['average'], 1) }} ms</b>
                                    <i>
                                        <span
                                            style="
                                                width: {{ 100 * $metrics['average'] / max(0.01, $slowest->first()['average']) }}%;
                                            "></span>
                                    </i>
                                </button>
                            @empty
                                <p class="blank">Chưa có dữ liệu.</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="report">
                        <div class="panel-title">
                            <h2>So sánh theo ngày</h2>
                            <p>Chọn ngày để xem báo cáo chi tiết</p>
                        </div>
                        <div class="scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Ngày</th>
                                        <th>Lượt gọi</th>
                                        <th>Thành công</th>
                                        <th>Trung bình</th>
                                        <th>Lỗi 4xx</th>
                                        <th>Lỗi 5xx</th>
                                        <th>Tỷ lệ lỗi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($daily as $day => $item)
                                        <tr class="{{ $day === $date ? 'current' : '' }}">
                                            <td>
                                                <a href="/?date={{ $day }}">{{ date('d/m/Y', strtotime($day)) }}</a>
                                            </td>
                                            @if ($item['count'])
                                                @php
                                                    $rate = round(100 * ($item['client'] + $item['server']) / $item['count'], 2);
                                                @endphp

                                                <td>{{ number_format($item['count'], 0, ',', '.') }}</td>
                                                <td>{{ round(100 * $item['success'] / $item['count'], 2) }}%</td>
                                                <td>{{ round($item['ms'] / $item['count'], 1) }} ms</td>
                                                <td>{{ $item['client'] }}</td>
                                                <td class="{{ $item['server'] ? 'error-count' : '' }}">
                                                    {{ $item['server'] }}
                                                </td>
                                                <td>
                                                    {{ $rate }}%
                                                    <progress value="{{ $rate }}" max="100"></progress>
                                                </td>
                                            @else
                                                <td colspan="6">Chưa có dữ liệu</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="report">
                        <div class="panel-title">
                            <h2>Phân tích lỗi · {{ count($issues) }} nhóm</h2>
                            <p>Tỷ lệ tính trên số lượt gọi của từng API trong ngày</p>
                        </div>
                        <div class="scroll">
                            @if (count($issues))
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Ưu tiên</th>
                                            <th>API và mã HTTP</th>
                                            <th>Lỗi / lượt gọi</th>
                                            <th>Lần đầu và gần nhất</th>
                                            <th>Hướng kiểm tra</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($issues as $issue)
                                            <tr>
                                                <td>
                                                    <em class="{{ ['', 'bad', 'warning', 'ok'][$issue['priority']] }}">
                                                        P{{ $issue['priority'] }}
                                                    </em>
                                                </td>
                                                <td class="wrap">
                                                    <b>HTTP {{ $issue['status'] }}</b>
                                                    <small><code>{{ $issue['api'] }}</code></small>
                                                </td>
                                                <td>
                                                    <b>
                                                        {{ $issue['count'] }} /
                                                        {{ $endpoints[$issue['api']]['count'] }}
                                                    </b>
                                                    <small>{{ round($issue['rate'], 2) }}%</small>
                                                </td>
                                                <td>
                                                    {{ substr($issue['first'], 6) }} –
                                                    {{ substr($issue['last']['time'], 6) }}
                                                    <small>{{ $issue['last']['ms'] }} ms · Mã yêu cầu gần nhất</small>
                                                    <code>{{ $issue['last']['id'] }}</code>
                                                </td>
                                                <td class="wrap">{{ $issue['advice'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <p class="blank">
                                    {{ $total ? 'Không ghi nhận lỗi HTTP 4xx hoặc 5xx trong ngày.' : 'Chưa có dữ liệu để đánh giá.' }}
                                </p>
                            @endif
                        </div>
                        <p class="note">
                            P1 · Kiểm tra ngay lỗi máy chủ 5xx. P2 · HTTP 429 hoặc lỗi 4xx cùng mã xảy ra ít nhất 5 lần
                            và chiếm từ 10% lượt gọi của API. P3 · Theo dõi các lỗi 4xx còn lại.
                        </p>
                    </div>
                </div>
                <section>
                    <p style="padding: 16px 18px 0">
                        Danh sách API thống kê cả ngày. Nhật ký và bộ lọc lỗi hiển thị tối đa 500 lượt gọi gần nhất của
                        ngày đã chọn. Chọn “Xuất lỗi CSV” để lấy toàn bộ lượt lỗi trong ngày.
                    </p>
                    <div class="tabs" id="mode">
                        <button data-mode="catalog" aria-pressed="true">Danh sách API</button>
                        <button data-mode="logs" aria-pressed="false">Nhật ký API</button>
                        <button data-mode="errors" aria-pressed="false">Chỉ xem lỗi</button>
                    </div>
                    <div class="filters">
                        <input
                            type="search"
                            placeholder="Tìm đường dẫn, phương thức, mã yêu cầu…"
                            aria-label="Tìm API" />
                        <select id="method" aria-label="Phương thức">
                            <option value="">Mọi phương thức</option>
                            @foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD'] as $method)
                                <option>{{ $method }}</option>
                            @endforeach
                        </select>
                        <select id="status" aria-label="Mã HTTP">
                            <option value="">Mọi mã HTTP</option>
                            @foreach ([2, 3, 4, 5] as $group)
                                <option value="{{ $group }}">{{ $group }}xx</option>
                            @endforeach
                        </select>
                        <span id="count"></span>
                    </div>
                    <div class="scroll">
                        <table id="catalog">
                            <thead>
                                <tr>
                                    <th>Phương thức</th>
                                    <th>Đường dẫn</th>
                                    <th>Tình trạng gần nhất</th>
                                    <th class="num">Lượt gọi</th>
                                    <th class="num">Lỗi</th>
                                    <th class="num">Trung bình</th>
                                    <th>Xử lý</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($routes as $route)
                                    @php
                                        $method = $route->methods()[0];
                                        $endpoint = $method.' /'.$route->uri();
                                        $metrics = $endpoints->get($endpoint);
                                        $last = $metrics['last'] ?? null;
                                        $status = $last['status'] ?? null;
                                    @endphp

                                    <tr data-method="{{ $method }}" data-status="{{ $status }}">
                                        <td><em class="{{ $method }}">{{ $method }}</em></td>
                                        <td>
                                            <button class="path" data-endpoint="{{ $endpoint }}" title="Xem nhật ký">
                                                <code>/{{ $route->uri() }}</code>
                                            </button>
                                        </td>
                                        <td>
                                            @if ($last)
                                                <em
                                                    class="{{ $status >= 500 ? 'bad' : ($status >= 400 ? 'warning' : ($status < 300 ? 'ok' : '')) }}"
                                                    title="{{ $last['time'] }}">
                                                    {{ $status }} ·
                                                    {{
                                                        match (intdiv($status, 100)) {
                                                            2 => 'Thành công',
                                                            3 => 'Chuyển hướng',
                                                            4 => 'Lỗi yêu cầu',
                                                            5 => 'Lỗi máy chủ',
                                                            default => 'Thông tin',
                                                        }
                                                    }}
                                                </em>
                                            @else
                                                <span style="color: #586b83">Chưa có dữ liệu</span>
                                            @endif
                                        </td>
                                        <td class="num">{{ $metrics['count'] ?? 0 }}</td>
                                        <td class="num">
                                            @if (! empty($metrics['errors']))
                                                <button
                                                    class="path error-count"
                                                    data-mode="errors"
                                                    data-endpoint="{{ $endpoint }}"
                                                    title="Xem lỗi của API">
                                                    {{ $metrics['errors'] }}
                                                </button>
                                            @else
                                                0
                                            @endif
                                        </td>
                                        <td class="num">{{ $metrics ? round($metrics['average'], 1).' ms' : '—' }}</td>
                                        <td>{{ class_basename($route->getActionName()) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <table id="logs" hidden>
                            <thead>
                                <tr>
                                    <th>Thời gian</th>
                                    <th>API</th>
                                    <th>HTTP</th>
                                    <th>Phản hồi</th>
                                    <th>Mã nhân viên</th>
                                    <th>Mã yêu cầu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr
                                        data-method="{{ $row['method'] }}"
                                        data-status="{{ $row['status'] }}"
                                        data-endpoint="{{ $row['method'].' /'.$row['uri'] }}"
                                        data-error="{{ (int) ($row['status'] >= 400) }}">
                                        <td>{{ $row['time'] }}</td>
                                        <td>
                                            <em class="{{ $row['method'] }}">{{ $row['method'] }}</em>
                                            <code>/{{ $row['uri'] }}</code>
                                        </td>
                                        <td>
                                            <em class="{{ $row['status'] >= 400 ? 'bad' : 'ok' }}">
                                                {{ $row['status'] }}
                                            </em>
                                        </td>
                                        <td>{{ $row['ms'] }} ms</td>
                                        <td>{{ $row['user'] ?? '—' }}</td>
                                        <td><code>{{ $row['id'] }}</code></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <p id="empty" hidden>Không có dữ liệu phù hợp.</p>
                    </div>
                </section>
            </main>
            <script>
                let mode = 'catalog'
                let endpoint = ''
                const method = document.querySelector('#method')
                const statusFilter = document.querySelector('#status')
                const tabs = document.querySelectorAll('.tabs button')
                const search = document.querySelector('[type=search]')
                function filterRows() {
                    for (const tab of tabs) tab.setAttribute('aria-pressed', tab.dataset.mode === mode)
                    let count = 0
                    for (const option of statusFilter.options) {
                        option.disabled = mode === 'errors' && ['2', '3'].includes(option.value)
                    }
                    const target = mode === 'catalog' ? 'catalog' : 'logs'
                    const query = search.value.trim().toLowerCase()
                    for (const table of document.querySelectorAll('section table')) {
                        table.hidden = table.id !== target
                        if (table.hidden) continue
                        for (const row of table.tBodies[0].rows) {
                            row.hidden =
                                (mode === 'errors' && row.dataset.error !== '1') ||
                                (method.value && row.dataset.method !== method.value) ||
                                (statusFilter.value && !row.dataset.status.startsWith(statusFilter.value)) ||
                                (endpoint
                                    ? row.dataset.endpoint !== endpoint
                                    : !row.textContent.toLowerCase().replace(/\s+/g, ' ').includes(query))
                            if (!row.hidden) count++
                        }
                    }
                    document.querySelector('#count').textContent = count + ' kết quả'
                    document.querySelector('#empty').hidden = count > 0
                }
                const refresh = document.querySelector('#refresh')
                const sync = document.querySelector('#sync')
                async function updateDashboard() {
                    if (document.hidden || refresh.disabled) return
                    refresh.disabled = true
                    try {
                        const response = await fetch(location.href, {
                            cache: 'no-store',
                            headers: { 'X-Monitor-Revision': document.querySelector('#overview').dataset.revision },
                            signal: AbortSignal.timeout(15000),
                        })
                        if (!response.ok) throw new Error()
                        if (response.status !== 204) {
                            const page = new DOMParser().parseFromString(await response.text(), 'text/html')
                            if (
                                !page.querySelector('#overview') ||
                                page.querySelector('[name=date]').defaultValue !==
                                    document.querySelector('[name=date]').defaultValue
                            ) {
                                location.reload()
                                return
                            }
                            const panel = document.querySelector('section .scroll')
                            const { scrollTop, scrollLeft } = panel
                            const positions = Array.from(document.querySelectorAll('.report .scroll'), (el) => [
                                el.scrollLeft,
                                el.scrollTop,
                            ])
                            for (const selector of ['#overview', '#catalog tbody', '#logs tbody']) {
                                document.querySelector(selector).replaceWith(page.querySelector(selector))
                            }
                            filterRows()
                            panel.scrollTo(scrollLeft, scrollTop)
                            document
                                .querySelectorAll('.report .scroll')
                                .forEach((el, i) => el.scrollTo(...positions[i]))
                        }
                        sync.textContent = 'Cập nhật lúc ' + new Date().toLocaleTimeString('vi-VN')
                    } catch {
                        sync.textContent = 'Chưa cập nhật được. Sẽ thử lại sau 5 giây.'
                    } finally {
                        refresh.disabled = false
                    }
                }
                refresh.onclick = updateDashboard
                document.addEventListener('visibilitychange', updateDashboard)
                if (document.querySelector('[name=date]').defaultValue === document.querySelector('[name=date]').max)
                    setInterval(updateDashboard, 5000)
                document.querySelector('main').addEventListener('click', (event) => {
                    const button = event.target.closest('button[data-mode],button[data-endpoint]')
                    if (!button) return
                    mode = button.dataset.mode || 'logs'
                    endpoint = button.dataset.endpoint || ''
                    search.value = endpoint
                    method.value = statusFilter.value = ''
                    filterRows()
                    document.querySelector('section .scroll').scrollTo(0, 0)
                    if (endpoint) document.querySelector('section').scrollIntoView({ block: 'start' })
                })
                search.oninput = () => {
                    endpoint = ''
                    filterRows()
                }
                method.onchange = statusFilter.onchange = filterRows
                filterRows()
            </script>
        @else
            <dialog open style="margin: 12vh auto">
                <h2>Đăng nhập</h2>
                <form method="post" action="/monitor/login">
                    @csrf
                    @if ($errors->any())
                        <p class="bad">{{ $errors->first() }}</p>
                    @endif

                    <label>
                        Số điện thoại
                        <input name="phone" type="tel" autocomplete="username" required />
                    </label>
                    <label>
                        Mật khẩu
                        <input type="password" name="password" autocomplete="current-password" required />
                    </label>
                    <button>Đăng nhập</button>
                </form>
            </dialog>
        @endisset
    </body>
</html>
