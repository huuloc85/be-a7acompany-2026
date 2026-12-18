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
            body {
                margin: 0;
                background: #f4f6fa;
                color: #182740;
                font:
                    14px/1.5 system-ui,
                    sans-serif;
            }
            main,
            nav {
                width: min(1160px, 94%);
                margin: auto;
            }
            header {
                background: #11243e;
                color: white;
            }
            nav,
            .bar,
            form,
            .filters {
                display: flex;
                align-items: center;
                gap: 12px;
                flex-wrap: wrap;
            }
            nav {
                min-height: 66px;
                padding: 10px 0;
            }
            nav strong {
                background: #4ee1bb;
                color: #11243e;
                padding: 5px 9px;
                border-radius: 7px;
            }
            nav span {
                margin-right: auto;
            }
            button,
            input,
            select {
                font: inherit;
                border: 1px solid #d4ddea;
                background: white;
                color: inherit;
                padding: 9px 13px;
                border-radius: 8px;
                max-width: 100%;
            }
            button {
                cursor: pointer;
                font-weight: 600;
                color: white;
                background: #1459c7;
                border-color: transparent;
            }
            button:hover {
                filter: brightness(1.14);
            }
            nav button {
                background: #294464;
            }
            h1 {
                font-size: clamp(24px, 4vw, 32px);
                margin: 0;
                letter-spacing: -0.8px;
            }
            p {
                margin: 4px 0;
                color: #586b83;
            }
            .bar {
                justify-content: space-between;
                margin: 30px 0 20px;
            }
            .stats {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 14px;
            }
            article,
            section,
            dialog {
                background: white;
                border: 1px solid #dae2ec;
                border-radius: 14px;
                box-shadow: 0 3px 7px #22395505;
                padding: 20px;
            }
            article b {
                font-size: 29px;
                display: block;
                margin-top: 6px;
                font-variant-numeric: tabular-nums;
            }
            section {
                margin: 20px 0;
                padding: 0;
                overflow: hidden;
            }
            .filters {
                padding: 18px;
            }
            .filters input {
                flex: 1;
                min-width: 160px;
            }
            .scroll {
                overflow: auto;
                max-height: 65vh;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                text-align: left;
                white-space: nowrap;
            }
            th,
            td {
                padding: 13px 20px;
                border-bottom: 1px solid #edf1f6;
            }
            th {
                background: #f3f6fa;
                color: #526683;
                position: sticky;
                top: 0;
                font-weight: 600;
            }
            tbody tr:hover {
                background: #f6faff;
            }
            code {
                font-size: 13px;
            }
            em {
                font: 700 12px monospace;
                padding: 5px 8px;
                border-radius: 6px;
                color: #175cbe;
                background: #eaf2ff;
            }
            .GET,
            .ok {
                color: #007458;
                background: #def8ee;
            }
            .warning {
                color: #914600;
                background: #fff3da;
            }
            .POST {
                color: #6943b0;
                background: #f1ecff;
            }
            .DELETE,
            .bad {
                color: #b7293b;
                background: #ffebee;
            }
            dialog {
                width: min(400px, 94%);
                color: inherit;
            }

            dialog label,
            dialog input {
                display: block;
                width: 100%;
            }
            dialog input {
                margin-top: 5px;
            }
            h2 {
                margin: 0 0 14px;
            }

            #empty {
                text-align: center;
                padding: 32px;
            }
            @media (max-width: 720px) {
                .stats {
                    grid-template-columns: repeat(2, 1fr);
                    gap: 8px;
                }
                article {
                    padding: 12px;
                }
                article b {
                    font-size: 23px;
                }
                td,
                th {
                    padding: 12px;
                }
                .filters {
                    padding: 12px;
                }
                nav {
                    gap: 6px;
                }
            }
        </style>
    </head>
    <body>
        @isset($routes)
            <header>
                <nav>
                    <strong>A7A</strong>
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
                        <h1>Theo dõi API</h1>
                        <p>Tối đa 500 lượt gọi gần nhất trên máy này.</p>
                    </div>
                    <button onclick="location.reload()">Làm mới</button>
                </div>
                <div class="stats">
                    <article>
                        Tổng số API
                        <b>{{ $routes->count() }}</b>
                    </article>

                    <article>
                        Lượt gọi
                        <b>{{ $rows->count() }}</b>
                    </article>
                    <article>
                        Phản hồi trung bình
                        <b>{{ $rows->isEmpty() ? '—' : round($rows->avg('ms'), 1).' ms' }}</b>
                    </article>
                    <article>
                        Lỗi 4xx / 5xx
                        <b>
                            {{ $rows->whereBetween('status', [400, 499])->count() }} /
                            {{ $rows->where('status', '>=', 500)->count() }}
                        </b>
                    </article>
                </div>
                <section>
                    <div class="filters">
                        <select id="mode" aria-label="Nội dung">
                            <option value="catalog">Danh sách API</option>
                            <option value="logs">Nhật ký API</option>
                            <option value="errors">Chỉ xem lỗi</option>
                        </select>
                        <input
                            type="search"
                            placeholder="Tìm đường dẫn, phương thức, mã yêu cầu…"
                            aria-label="Tìm API" />
                        <span id="count"></span>
                    </div>
                    <div class="scroll">
                        <table id="catalog">
                            <thead>
                                <tr>
                                    <th>Phương thức</th>
                                    <th>Đường dẫn</th>
                                    <th>Tình trạng gần nhất</th>
                                    <th>Xử lý</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($routes as $route)
                                    <tr>
                                        <td>
                                            <em class="{{ $route->methods()[0] }}">
                                                {{ implode(', ', array_diff($route->methods(), ['HEAD'])) }}
                                            </em>
                                        </td>
                                        <td><code>/{{ $route->uri() }}</code></td>
                                        <td>
                                            @php
                                                $last = $latest[$route->methods()[0]][$route->uri()] ?? null;
                                                $status = $last['status'] ?? null;
                                            @endphp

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
                                    <tr data-error="{{ (int) ($row['status'] >= 400) }}">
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
                const mode = document.querySelector('#mode')
                const search = document.querySelector('[type=search]')
                function filterRows() {
                    let count = 0
                    const target = mode.value === 'catalog' ? 'catalog' : 'logs'
                    const query = search.value.trim().toLowerCase()
                    for (const table of document.querySelectorAll('table')) {
                        table.hidden = table.id !== target
                        if (table.hidden) continue
                        for (const row of table.tBodies[0].rows) {
                            row.hidden =
                                (mode.value === 'errors' && row.dataset.error !== '1') ||
                                !row.textContent.toLowerCase().includes(query)
                            if (!row.hidden) count++
                        }
                    }
                    document.querySelector('#count').textContent = count + ' kết quả'
                    document.querySelector('#empty').hidden = count > 0
                }
                mode.onchange = search.oninput = filterRows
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
