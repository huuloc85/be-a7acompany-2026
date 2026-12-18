<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Danh sách API | A7A</title>
        <style>
            body {
                margin: 3rem auto;
                max-width: 960px;
                padding: 0 1rem;
                font: 16px/1.5 system-ui;
                color: #17324a;
            }
            input {
                width: 100%;
                padding: 0.75rem;
                border: 1px solid #abc;
                border-radius: 6px;
                font: inherit;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 1rem;
            }
            th,
            td {
                text-align: left;
                padding: 0.7rem;
                border-bottom: 1px solid #dae3eb;
                overflow-wrap: anywhere;
            }
            th {
                background: #eef5fa;
                position: sticky;
                top: 0;
            }
            td:first-child {
                color: #006956;
                font-weight: 600;
            }
        </style>
    </head>
    <body>
        <h1>Danh sách API</h1>
        <input type="search" aria-label="Tìm API" placeholder="Tìm theo phương thức hoặc đường dẫn" />
        <table>
            <thead>
                <tr>
                    <th>Phương thức</th>
                    <th>Đường dẫn</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($routes as $route)
                    <tr>
                        <td>{{ implode(', ', array_diff($route->methods(), ['HEAD'])) }}</td>
                        <td><code>/{{ $route->uri() }}</code></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p hidden>Không tìm thấy API.</p>
        <script>
            const rows = document.querySelectorAll('tbody tr')
            document.querySelector('input').addEventListener('input', (event) => {
                const query = event.target.value.trim().toLowerCase()
                for (const row of rows) {
                    row.hidden = !row.textContent.toLowerCase().includes(query)
                }
                document.querySelector('p').hidden = !!document.querySelector('tbody tr:not([hidden])')
            })
        </script>
    </body>
</html>
