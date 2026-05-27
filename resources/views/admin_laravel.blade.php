<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lina Admin Laravel</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f4f7fb;
            --card: #ffffff;
            --text: #172033;
            --muted: #62708a;
            --line: #d7deea;
            --accent: #145af2;
            --accent-dark: #0c44bb;
            --danger: #cf334d;
            --success: #13795b;
            --shadow: 0 20px 50px rgba(22, 32, 51, 0.12);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: linear-gradient(180deg, #eef4ff 0%, var(--bg) 100%);
            color: var(--text);
        }
        .page {
            max-width: 1440px;
            margin: 0 auto;
            padding: 24px;
        }
        .hero, .card {
            background: var(--card);
            border: 1px solid rgba(215, 222, 234, 0.9);
            border-radius: 20px;
            box-shadow: var(--shadow);
        }
        .hero {
            padding: 24px;
            margin-bottom: 20px;
        }
        .hero h1 {
            margin: 0 0 8px;
            font-size: 30px;
        }
        .hero p {
            margin: 0;
            color: var(--muted);
            line-height: 1.5;
        }
        .card { padding: 20px; }
        .hidden { display: none !important; }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .toolbar-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        input, select, textarea, button { font: inherit; }
        input, select, textarea {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 12px 14px;
            background: #fff;
            color: var(--text);
        }
        textarea {
            min-height: 360px;
            resize: vertical;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 13px;
            line-height: 1.55;
        }
        button {
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            cursor: pointer;
            font-weight: 700;
        }
        .primary { background: var(--accent); color: #fff; }
        .primary:hover { background: var(--accent-dark); }
        .secondary { background: #edf2ff; color: var(--accent-dark); }
        .danger { background: #fff1f4; color: var(--danger); }
        .success { background: #e9f8f2; color: var(--success); }
        .grid {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(320px, 0.85fr);
            gap: 20px;
        }
        .table-wrap {
            overflow: auto;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 820px;
        }
        th, td {
            padding: 12px 14px;
            border-bottom: 1px solid #e9eef6;
            text-align: left;
            vertical-align: top;
            font-size: 13px;
        }
        th {
            position: sticky;
            top: 0;
            background: #f8fbff;
            z-index: 1;
        }
        tr[data-clickable="true"] { cursor: pointer; }
        tr[data-clickable="true"]:hover { background: #f6f9ff; }
        .meta {
            color: var(--muted);
            font-size: 12px;
        }
        .status {
            min-height: 24px;
            margin-top: 12px;
            font-size: 13px;
            font-weight: 700;
        }
        .status.error { color: var(--danger); }
        .status.ok { color: var(--success); }
        .login-grid {
            display: grid;
            gap: 14px;
            max-width: 420px;
        }
        .empty {
            padding: 28px;
            text-align: center;
            color: var(--muted);
        }
        .editor-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 14px;
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 999px;
            background: #f3f7ff;
            color: #274373;
            font-size: 12px;
            font-weight: 700;
        }
        @media (max-width: 1100px) {
            .grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="page">
        <section class="hero">
            <h1>Lina Admin Laravel</h1>
            <p>Отдельная админка на этом же Laravel-проекте. Интерфейс похож на текущий /admin, но данные и авторизация идут уже через локальный Laravel API и нашу PostgreSQL.</p>
        </section>

        <section class="card" id="auth-card">
            <div class="login-grid">
                <div>
                    <label for="email">Email</label>
                    <input type="email" id="email" placeholder="admin@example.com">
                </div>
                <div>
                    <label for="password">Пароль</label>
                    <input type="password" id="password" placeholder="Введите пароль">
                </div>
                <div class="toolbar-group">
                    <button class="primary" id="login-btn">Войти</button>
                    <button class="secondary" id="restore-session-btn">Восстановить сессию</button>
                </div>
                <div class="status" id="auth-status"></div>
            </div>
        </section>

        <section class="card hidden" id="admin-card">
            <div class="toolbar">
                <div class="toolbar-group">
                    <div style="min-width: 260px;">
                        <label for="table-select">Таблица</label>
                        <select id="table-select"></select>
                    </div>
                    <div style="min-width: 220px;">
                        <label for="search-input">Поиск по загруженным строкам</label>
                        <input type="text" id="search-input" placeholder="id, title, email...">
                    </div>
                    <div class="pill" id="session-pill">Не авторизован</div>
                </div>
                <div class="toolbar-group">
                    <button class="secondary" id="refresh-btn">Обновить</button>
                    <button class="success" id="new-btn">Новая запись</button>
                    <button class="danger" id="logout-btn">Выйти</button>
                </div>
            </div>

            <div class="grid">
                <div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 180px;">Ключ</th>
                                    <th style="width: 220px;">Главное</th>
                                    <th>Данные</th>
                                </tr>
                            </thead>
                            <tbody id="rows-body">
                                <tr><td colspan="3" class="empty">Загрузка…</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="status" id="table-status"></div>
                </div>

                <div>
                    <label for="editor">JSON записи</label>
                    <textarea id="editor" spellcheck="false">{}</textarea>
                    <div class="meta" id="editor-meta">Выберите запись слева или создайте новую.</div>
                    <div class="editor-actions">
                        <button class="primary" id="save-btn">Сохранить</button>
                        <button class="danger" id="delete-btn">Удалить</button>
                    </div>
                    <div class="status" id="editor-status"></div>
                </div>
            </div>
        </section>
    </div>

    <script>
        const TABLES = @json($tables);
        const API_BASE = '/admin_laravel/api';
        const CSRF_TOKEN = document.querySelector('meta[name=\"csrf-token\"]').content;

        const authCard = document.getElementById('auth-card');
        const adminCard = document.getElementById('admin-card');
        const authStatus = document.getElementById('auth-status');
        const tableStatus = document.getElementById('table-status');
        const editorStatus = document.getElementById('editor-status');
        const sessionPill = document.getElementById('session-pill');
        const tableSelect = document.getElementById('table-select');
        const searchInput = document.getElementById('search-input');
        const rowsBody = document.getElementById('rows-body');
        const editor = document.getElementById('editor');
        const editorMeta = document.getElementById('editor-meta');

        const state = {
            selectedTable: TABLES[0]?.name ?? '',
            rows: [],
            filteredRows: [],
            selectedRow: null,
            isNewRecord: false,
        };

        async function apiFetch(path, options = {}) {
            const response = await fetch(`${API_BASE}${path}`, {
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    ...(options.headers || {}),
                },
                ...options,
            });

            const text = await response.text();
            const data = text ? JSON.parse(text) : {};

            if (!response.ok) {
                throw new Error(data.message || 'Запрос завершился ошибкой.');
            }

            return data;
        }

        function showAuthenticatedUi(user) {
            const userLabel = user?.email || user?.id || 'Авторизован';
            sessionPill.textContent = userLabel;
            authCard.classList.add('hidden');
            adminCard.classList.remove('hidden');
        }

        function showLoggedOutUi() {
            authCard.classList.remove('hidden');
            adminCard.classList.add('hidden');
            sessionPill.textContent = 'Не авторизован';
        }

        function setStatus(el, message, kind = '') {
            el.textContent = message || '';
            el.className = 'status' + (kind ? ' ' + kind : '');
        }

        function getTableConfig(tableName = state.selectedTable) {
            return TABLES.find((table) => table.name === tableName);
        }

        function buildKeyLabel(row, keys) {
            return keys.map((key) => `${key}: ${String(row[key] ?? '—')}`).join(' · ');
        }

        function guessHeadline(row) {
            return row.title || row.name || row.email || row.username || row.full_name || row.id || 'Запись';
        }

        function guessDetails(row) {
            const preferredKeys = ['description', 'content', 'text', 'city', 'address', 'created_at', 'updated_at'];
            const parts = preferredKeys
                .filter((key) => row[key] !== undefined && row[key] !== null && row[key] !== '')
                .slice(0, 3)
                .map((key) => `${key}: ${String(row[key]).slice(0, 90)}`);
            return parts.join(' | ');
        }

        function normalizeSearch(value) {
            return String(value || '').trim().toLowerCase();
        }

        function applySearch() {
            const query = normalizeSearch(searchInput.value);
            if (!query) {
                state.filteredRows = [...state.rows];
            } else {
                state.filteredRows = state.rows.filter((row) =>
                    JSON.stringify(row).toLowerCase().includes(query)
                );
            }
            renderRows();
        }

        function renderRows() {
            if (!state.filteredRows.length) {
                rowsBody.innerHTML = '<tr><td colspan=\"3\" class=\"empty\">Нет записей для отображения.</td></tr>';
                return;
            }

            const config = getTableConfig();
            rowsBody.innerHTML = state.filteredRows.map((row, index) => {
                const isSelected = state.selectedRow && config.keys.every((key) => state.selectedRow[key] === row[key]);
                return `
                    <tr data-clickable=\"true\" data-index=\"${index}\" style=\"${isSelected ? 'background:#edf4ff;' : ''}\">
                        <td>${escapeHtml(buildKeyLabel(row, config.keys))}</td>
                        <td>
                            <strong>${escapeHtml(String(guessHeadline(row)))}</strong><br>
                            <span class=\"meta\">${escapeHtml(config.name)}</span>
                        </td>
                        <td class=\"meta\">${escapeHtml(guessDetails(row) || 'Без краткого описания')}</td>
                    </tr>
                `;
            }).join('');

            rowsBody.querySelectorAll('tr[data-clickable=\"true\"]').forEach((rowEl) => {
                rowEl.addEventListener('click', () => {
                    const index = Number(rowEl.dataset.index);
                    selectRow(state.filteredRows[index], false);
                });
            });
        }

        function selectRow(row, isNewRecord) {
            state.selectedRow = row ? JSON.parse(JSON.stringify(row)) : null;
            state.isNewRecord = Boolean(isNewRecord);
            editor.value = JSON.stringify(state.selectedRow || {}, null, 2);
            const config = getTableConfig();
            editorMeta.textContent = state.selectedRow
                ? `${state.isNewRecord ? 'Новая запись' : 'Редактирование'} · ${config.name} · ${buildKeyLabel(state.selectedRow, config.keys)}`
                : 'Выберите запись слева или создайте новую.';
            renderRows();
        }

        async function ensureSession() {
            try {
                const data = await apiFetch('/session', { method: 'GET' });
                showAuthenticatedUi(data.user);
                return data.user;
            } catch (_error) {
                showLoggedOutUi();
                return null;
            }
        }

        async function loadTable() {
            const user = await ensureSession();
            if (!user) {
                setStatus(tableStatus, 'Сессия не найдена.', 'error');
                return;
            }

            const config = getTableConfig();
            setStatus(tableStatus, `Загружаю ${config.label}…`);
            setStatus(editorStatus, '');

            const data = await apiFetch(`/tables/${config.name}`, { method: 'GET' });
            state.rows = Array.isArray(data.rows) ? data.rows : [];
            state.selectedRow = null;
            state.isNewRecord = false;
            editor.value = '{}';
            editorMeta.textContent = 'Выберите запись слева или создайте новую.';
            applySearch();
            setStatus(tableStatus, `Загружено ${state.rows.length} записей из ${config.name}.`, 'ok');
        }

        function getPayloadAndFilter() {
            const config = getTableConfig();
            let payload;

            try {
                payload = JSON.parse(editor.value || '{}');
            } catch (error) {
                throw new Error('JSON невалидный: ' + error.message);
            }

            const filter = {};
            for (const key of config.keys) {
                const value = state.selectedRow?.[key] ?? payload[key];
                if (value === undefined || value === null || value === '') {
                    if (!state.isNewRecord) {
                        throw new Error(`Не найден ключ \"${key}\" для обновления/удаления.`);
                    }
                } else {
                    filter[key] = value;
                }
            }

            return { payload, filter, config };
        }

        async function saveRecord() {
            try {
                const user = await ensureSession();
                if (!user) return;

                const { payload, filter, config } = getPayloadAndFilter();
                setStatus(editorStatus, 'Сохраняю…');

                if (state.isNewRecord) {
                    await apiFetch(`/tables/${config.name}`, {
                        method: 'POST',
                        body: JSON.stringify({ payload }),
                    });
                } else {
                    await apiFetch(`/tables/${config.name}`, {
                        method: 'PUT',
                        body: JSON.stringify({ payload, filter }),
                    });
                }

                setStatus(editorStatus, 'Сохранено.', 'ok');
                await loadTable();
            } catch (error) {
                setStatus(editorStatus, error.message || 'Не удалось сохранить запись.', 'error');
            }
        }

        async function deleteRecord() {
            try {
                const user = await ensureSession();
                if (!user) return;
                if (state.isNewRecord || !state.selectedRow) {
                    throw new Error('Сначала выберите существующую запись.');
                }
                if (!confirm('Удалить выбранную запись?')) return;

                const { filter, config } = getPayloadAndFilter();
                setStatus(editorStatus, 'Удаляю…');

                await apiFetch(`/tables/${config.name}`, {
                    method: 'DELETE',
                    body: JSON.stringify({ filter }),
                });

                setStatus(editorStatus, 'Запись удалена.', 'ok');
                await loadTable();
            } catch (error) {
                setStatus(editorStatus, error.message || 'Не удалось удалить запись.', 'error');
            }
        }

        function createRecordTemplate() {
            const config = getTableConfig();
            const template = {};
            config.keys.forEach((key) => {
                template[key] = '';
            });
            selectRow(template, true);
            setStatus(editorStatus, 'Заполните JSON новой записи и сохраните.', 'ok');
        }

        function escapeHtml(value) {
            return String(value)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        async function login() {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            if (!email || !password) {
                setStatus(authStatus, 'Введите email и пароль.', 'error');
                return;
            }

            try {
                setStatus(authStatus, 'Выполняю вход…');
                const data = await apiFetch('/login', {
                    method: 'POST',
                    body: JSON.stringify({ email, password }),
                });
                showAuthenticatedUi(data.user);
                setStatus(authStatus, 'Вход выполнен.', 'ok');
                await loadTable();
            } catch (error) {
                setStatus(authStatus, error.message || 'Не удалось выполнить вход.', 'error');
            }
        }

        async function logout() {
            await apiFetch('/logout', { method: 'POST', body: JSON.stringify({}) });
            state.rows = [];
            state.filteredRows = [];
            state.selectedRow = null;
            state.isNewRecord = false;
            rowsBody.innerHTML = '<tr><td colspan=\"3\" class=\"empty\">Сессия завершена.</td></tr>';
            editor.value = '{}';
            showLoggedOutUi();
            setStatus(authStatus, 'Вы вышли из админки.', 'ok');
            setStatus(tableStatus, '');
            setStatus(editorStatus, '');
        }

        function bootstrapTableSelect() {
            tableSelect.innerHTML = TABLES.map((table) => (
                `<option value=\"${table.name}\">${table.label}</option>`
            )).join('');
            tableSelect.value = state.selectedTable;
        }

        document.getElementById('login-btn').addEventListener('click', login);
        document.getElementById('restore-session-btn').addEventListener('click', loadTable);
        document.getElementById('refresh-btn').addEventListener('click', loadTable);
        document.getElementById('new-btn').addEventListener('click', createRecordTemplate);
        document.getElementById('save-btn').addEventListener('click', saveRecord);
        document.getElementById('delete-btn').addEventListener('click', deleteRecord);
        document.getElementById('logout-btn').addEventListener('click', logout);

        tableSelect.addEventListener('change', async (event) => {
            state.selectedTable = event.target.value;
            searchInput.value = '';
            await loadTable();
        });

        searchInput.addEventListener('input', applySearch);

        bootstrapTableSelect();
        ensureSession();
    </script>
</body>
</html>
