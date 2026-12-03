<?php declare(strict_types = 1);

/**
 * @var CView $this
 * @var array $data
 */

$month             = (int) ($data['month'] ?? date('n'));
$year              = (int) ($data['year'] ?? date('Y'));
$selected_group    = (string) ($data['selected_group'] ?? '0');
$groups            = $data['groups'] ?? [];
$team_users        = $data['team_users'] ?? [];
$sched_data        = $data['sched_data'] ?? [];
$today_str         = date('Y-m-d');

// Escape para qualquer valor dinâmico em HTML (conteúdo ou atributo).
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$month_names = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];

$prev_month = $month - 1; $prev_year = $year;
if ($prev_month < 1) { $prev_month = 12; $prev_year--; }
$next_month = $month + 1; $next_year = $year;
if ($next_month > 12) { $next_month = 1; $next_year++; }

$first_day_dt  = new DateTime(sprintf('%04d-%02d-01', $year, $month));
$first_weekday = (int) $first_day_dt->format('N') - 1;
$days_in_month = (int) $first_day_dt->format('t');

// Select de time com o componente nativo do Zabbix (acompanha o tema).
$team_select = (new CSelect('usrgrpid'))
    ->setId('plt-team-select')
    ->setValue($selected_group);
foreach ($groups as $g) {
    $team_select->addOption(new CSelectOption($g['usrgrpid'], $g['name']));
}

ob_start();
?>
<style>
/*
 * Sem cores fixas de tema escuro: textos herdam a cor do tema ativo e fundos/bordas
 * usam tons translúcidos, legíveis tanto no tema claro quanto no escuro.
 */
.plt-wrap { padding: 0 0 20px; }
.plt-nav { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; padding: 10px 15px; border-radius: 4px; border: 1px solid rgba(128, 128, 128, .35); background: rgba(128, 128, 128, .08); }
.plt-nav .plt-month-label { margin: 0; font-size: 15px; font-weight: 600; text-align: center; min-width: 120px; }
.plt-nav .plt-team-label { font-weight: 600; margin-left: auto; }
.plt-cal { width: 100%; border-collapse: collapse; table-layout: fixed; height: calc(100vh - 340px); min-height: 480px; }
.plt-cal th { text-align: center; padding: 8px 4px; font-size: 12px; font-weight: 600; border: 1px solid rgba(128, 128, 128, .35); background: rgba(128, 128, 128, .12); }
.plt-cal td { border: 1px solid rgba(128, 128, 128, .35); vertical-align: top; padding: 0; cursor: pointer; transition: background .1s; height: 1%; position: relative; }
.plt-cell-inner { position: absolute; top: 0; left: 0; right: 0; bottom: 0; overflow: hidden; padding: 7px 8px; }
.plt-cal td:hover { background: rgba(128, 128, 128, .15); }
.plt-cal td.empty { background: rgba(128, 128, 128, .06); cursor: default; }
.plt-cal td.has-tech { background: rgba(52, 175, 103, .14); }
.plt-cal td.has-tech:hover { background: rgba(52, 175, 103, .24); }
.plt-cal td.today { background: rgba(233, 144, 3, .14); outline: 2px solid #e99003; outline-offset: -2px; }
.plt-cal td.today:hover { background: rgba(233, 144, 3, .24); }
.plt-cal td.past { opacity: .55; }
.plt-day-num { font-size: 13px; font-weight: 700; display: flex; justify-content: space-between; align-items: center; }
.plt-today-badge { background: #e99003; color: #1a1000; border-radius: 3px; padding: 0 5px; font-size: 10px; font-weight: 700; }
.plt-tech, .plt-tech-reserva { font-size: 11px; font-weight: 600; margin-top: 4px; }
.plt-tech-reserva { margin-top: 1px; }
.plt-phone, .plt-phone-reserva { font-size: 10px; opacity: .8; margin-top: 2px; }
.plt-muted { font-size: 10px; opacity: .6; margin-top: 2px; font-style: italic; }
.plt-reserva-label { font-size: 9px; opacity: .6; margin-top: 5px; text-transform: uppercase; }
.plt-del { font-size: 10px; color: #e45959; background: none; border: 0; padding: 0; cursor: pointer; font-weight: normal; }
.plt-del:hover { text-decoration: underline; }
.plt-form-panel { margin-top: 24px; border: 1px solid rgba(128, 128, 128, .35); background: rgba(128, 128, 128, .08); border-radius: 4px; padding: 20px 24px; }
.plt-form-panel h3 { margin: 0 0 18px; font-size: 15px; font-weight: 600; }
.plt-form-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
.plt-form-row label { font-weight: 600; font-size: 13px; }
.plt-multiselect-wrap { flex: 1; min-width: 0; position: relative; }
.plt-select-row { display: flex; align-items: stretch; flex: 0 1 300px; min-width: 220px; }
.plt-select-row .multiselect { flex: 1; min-width: 0; margin-right: 0 !important; border-radius: 4px 0 0 4px; border-right: 0 !important; }
.plt-select-row .btn { border-radius: 0 4px 4px 0; white-space: nowrap; flex-shrink: 0; align-self: stretch; }
/* O fundo do dropdown é copiado do fundo da página via JS (pltApplyThemeBackground). */
.plt-ac-dropdown { display: none; position: absolute; z-index: 1100; top: 100%; left: 0; right: 0; border: 1px solid rgba(128, 128, 128, .5); max-height: 220px; overflow-y: auto; box-shadow: 0 4px 10px rgba(0, 0, 0, .25); }
.plt-ac-dropdown.open { display: block; }
.plt-ac-item { padding: 7px 10px; font-size: 13px; cursor: pointer; border-bottom: 1px solid rgba(128, 128, 128, .2); }
.plt-ac-item:last-child { border-bottom: none; }
.plt-ac-item:hover { background: rgba(128, 128, 128, .2); }
.plt-ac-item mark { background: none; color: #e99003; font-weight: 700; }
.plt-week-info { font-size: 12px; opacity: .8; font-style: italic; margin-top: 5px; }
</style>

<div id="plt-modal-bg" class="overlay-bg" style="display:none;"></div>

<div id="plt-modal" class="overlay-dialogue modal-popup modal-popup-medium" style="display:none; top:60px; left:50%; transform:translateX(-50%);" role="dialog" aria-modal="true">
    <div class="overlay-dialogue-header">
        <h4 id="plt-modal-title">Selecionar Técnico de Plantão</h4>
        <button type="button" class="btn-overlay-close" title="Fechar" data-plt-close></button>
    </div>
    <div class="overlay-dialogue-body">
        <table class="list-table" id="plt-modal-table">
            <thead><tr><th>Nome</th><th>Telefone</th></tr></thead>
            <tbody>
                <?php foreach ($team_users as $tu):
                    $fullname = trim($tu['name'] . ' ' . $tu['surname']);
                    $display_val = $fullname . ($tu['phone'] !== '' ? ' (' . $tu['phone'] . ')' : '');
                ?>
                <tr>
                    <td><a href="#" class="plt-pick" data-userid="<?= (int) $tu['userid'] ?>" data-display="<?= $e($display_val) ?>"><?= $e($fullname) ?></a></td>
                    <td><?= $tu['phone'] !== '' ? $e($tu['phone']) : '<span class="plt-muted">sem telefone</span>' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="overlay-dialogue-footer"><button type="button" class="btn-alt" data-plt-close>Cancelar</button></div>
</div>

<div class="plt-wrap">
    <div class="plt-nav">
        <button type="button" class="btn-icon zi-chevron-left" title="Mês anterior" data-month="<?= $prev_month ?>" data-year="<?= $prev_year ?>"></button>
        <span class="plt-month-label"><?= $e($month_names[$month] . ' ' . $year) ?></span>
        <button type="button" class="btn-icon zi-chevron-right" title="Próximo mês" data-month="<?= $next_month ?>" data-year="<?= $next_year ?>"></button>

        <label class="plt-team-label" for="plt-team-select">Time:</label>
        <?= $team_select->toString() ?>

        <button type="button" class="btn btn-alt" id="plt-btn-phones">Gerenciar Telefones</button>
        <button type="button" class="btn btn-alt" id="plt-btn-audit">Histórico</button>
    </div>

    <table class="plt-cal">
        <thead>
            <tr><th>Segunda</th><th>Terça</th><th>Quarta</th><th>Quinta</th><th>Sexta</th><th>Sábado</th><th>Domingo</th></tr>
        </thead>
        <tbody>
        <?php
        $day = 1; $cell = 0;
        echo '<tr>';
        for ($i = 0; $i < $first_weekday; $i++) {
            echo '<td class="empty"></td>'; $cell++;
        }
        while ($day <= $days_in_month) {
            $date_str = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $is_today = ($date_str === $today_str);
            $is_past  = ($date_str < $today_str);

            $entry_principal = $sched_data[$date_str]['principal'] ?? null;
            $entry_reserva   = $sched_data[$date_str]['reserva'] ?? null;

            $name_principal = $entry_principal ? trim($entry_principal['name'] . ' ' . $entry_principal['surname']) : '';
            $name_reserva   = $entry_reserva ? trim($entry_reserva['name'] . ' ' . $entry_reserva['surname']) : '';

            $cls = [];
            if ($is_today) $cls[] = 'today';
            if ($is_past)  $cls[] = 'past';
            if ($entry_principal) $cls[] = 'has-tech';

            // Dados vão em atributos data-* (escapados) e o clique é tratado no JavaScript,
            // em vez de montar código JS dentro de onclick="...".
            echo '<td' . ($cls ? ' class="' . implode(' ', $cls) . '"' : '') .
                ' data-date="' . $date_str . '"' .
                ' data-userid="' . ($entry_principal ? (int) $entry_principal['userid'] : '') . '"' .
                ' data-name="' . $e($name_principal) . '"' .
                ' data-userid-reserva="' . ($entry_reserva ? (int) $entry_reserva['userid'] : '') . '"' .
                ' data-name-reserva="' . $e($name_reserva) . '">';
            echo '<div class="plt-cell-inner">';
            echo '<div class="plt-day-num"><span>' . $day . '</span>';

            if ($is_today) {
                echo '<span class="plt-today-badge">Hoje</span>';
            }

            if ($entry_principal || $entry_reserva) {
                echo '<button type="button" class="plt-del" tabindex="-1" data-date="' . $date_str . '" title="Remover o plantão deste dia">[x]</button>';
            }
            echo '</div>';

            if ($entry_principal) {
                echo '<div class="plt-tech">' . $e($name_principal) . '</div>';
                echo $entry_principal['phone'] !== ''
                    ? '<div class="plt-phone">' . $e($entry_principal['phone']) . '</div>'
                    : '<div class="plt-muted">sem telefone</div>';
            }

            if ($entry_reserva) {
                echo '<div class="plt-reserva-label">Reserva:</div>';
                echo '<div class="plt-tech-reserva">' . $e($name_reserva) . '</div>';
                echo $entry_reserva['phone'] !== '' ? '<div class="plt-phone-reserva">' . $e($entry_reserva['phone']) . '</div>' : '';
            }

            echo '</div></td>';
            $day++; $cell++;
            if ($cell % 7 === 0 && $day <= $days_in_month) echo '</tr><tr>';
        }
        $remaining = $cell % 7;
        if ($remaining > 0) {
            for ($i = 0; $i < (7 - $remaining); $i++) echo '<td class="empty"></td>';
        }
        echo '</tr>';
        ?>
        </tbody>
    </table>

    <?php if ($selected_group !== '0'): ?>
    <div class="plt-form-panel">
        <h3 id="plt-form-title">Escalar Técnico (Dia Selecionado: <?= date('d/m/Y') ?>)</h3>
        <form method="post" action="zabbix.php?action=plantao.save" id="plt-form">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= $e(CCsrfTokenHelper::get('plantao.save')) ?>">
            <input type="hidden" name="month" value="<?= $month ?>">
            <input type="hidden" name="year" value="<?= $year ?>">
            <input type="hidden" name="usrgrpid" value="<?= $e($selected_group) ?>">
            <input type="hidden" id="userid" name="userid" value="">
            <input type="hidden" id="userid_reserva" name="userid_reserva" value="">
            <input type="hidden" id="schedule_date" name="schedule_date" value="<?= $today_str ?>">
            <input type="hidden" id="save_mode" name="save_mode" value="day">

            <div class="plt-form-row">
                <label for="plt-selected-name">Técnico:</label>
                <div class="plt-select-row">
                    <div class="multiselect plt-multiselect-wrap">
                        <input type="text" id="plt-selected-name" placeholder="Nenhum técnico selecionado" autocomplete="off">
                        <div class="plt-ac-dropdown" id="plt-ac-dropdown"></div>
                    </div>
                    <button type="button" class="btn" data-plt-open="main">Selecionar</button>
                </div>

                <label for="plt-selected-reserva" style="margin-left:16px;">Técnico Reserva:</label>
                <div class="plt-select-row">
                    <div class="multiselect plt-multiselect-wrap">
                        <input type="text" id="plt-selected-reserva" placeholder="Nenhum técnico selecionado" autocomplete="off">
                        <div class="plt-ac-dropdown" id="plt-ac-dropdown-reserva"></div>
                    </div>
                    <button type="button" class="btn" data-plt-open="reserva">Selecionar</button>
                </div>
            </div>

            <div class="plt-form-row" style="margin-top: 15px; justify-content: flex-start; gap: 12px;">
                <button type="submit" class="btn" data-save-mode="day">Salvar Apenas Este Dia</button>
                <button type="submit" class="btn btn-alt" data-save-mode="week">Salvar Semana Inteira</button>
                <div class="plt-week-info" id="plt-week-info"></div>
            </div>
        </form>

        <!-- Remoção via POST com token CSRF (antes era um link GET). -->
        <form method="post" action="zabbix.php?action=plantao.delete" id="plt-del-form" style="display:none;">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= $e(CCsrfTokenHelper::get('plantao.delete')) ?>">
            <input type="hidden" name="usrgrpid" value="<?= $e($selected_group) ?>">
            <input type="hidden" name="month" value="<?= $month ?>">
            <input type="hidden" name="year" value="<?= $year ?>">
            <input type="hidden" name="date" id="plt-del-date" value="">
        </form>
    </div>
    <?php else: ?>
    <div class="plt-form-panel">Você não é membro de nenhum time que possa gerenciar.</div>
    <?php endif; ?>
</div>

<script>
(function() {
    var PLT_USERS = <?= json_encode(array_values(array_map(static fn($u) => [
        'userid'  => (int) $u['userid'],
        'name'    => trim($u['name'] . ' ' . $u['surname']),
        'display' => trim($u['name'] . ' ' . $u['surname']) . ($u['phone'] !== '' ? ' (' . $u['phone'] . ')' : '')
    ], $team_users)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    var form = document.getElementById('plt-form');
    var teamSelect = document.getElementById('plt-team-select');
    var modalCtx = 'main';

    function byId(id) { return document.getElementById(id); }

    function teamId() { return teamSelect ? teamSelect.value : ''; }

    function navigate(m, y) {
        window.location.href = 'zabbix.php?action=plantao.list&month=' + encodeURIComponent(m) +
            '&year=' + encodeURIComponent(y) + '&usrgrpid=' + encodeURIComponent(teamId());
    }

    function formatDateStr(dateStr) {
        var p = dateStr.split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function weekRange(dateStr) {
        var d = new Date(dateStr + 'T00:00:00');
        var dow = d.getDay();
        var diff = (dow === 0) ? 6 : dow - 1;
        var mon = new Date(d); mon.setDate(d.getDate() - diff);
        var sun = new Date(mon); sun.setDate(mon.getDate() + 6);
        function fmt(dt) { return ('0' + dt.getDate()).slice(-2) + '/' + ('0' + (dt.getMonth() + 1)).slice(-2) + '/' + dt.getFullYear(); }
        return 'Gera Escala: ' + fmt(mon) + ' a ' + fmt(sun);
    }

    function updateWeekInfo() {
        if (!form) return;
        var val = byId('schedule_date').value;
        if (val) {
            byId('plt-week-info').textContent = '| ' + weekRange(val);
            byId('plt-form-title').textContent = 'Escalar Técnico (Dia Selecionado: ' + formatDateStr(val) + ')';
        }
    }

    function selectDay(td) {
        if (!form) return;
        byId('schedule_date').value = td.dataset.date;
        updateWeekInfo();
        byId('userid').value = td.dataset.userid || '';
        byId('plt-selected-name').value = td.dataset.name || '';
        byId('userid_reserva').value = td.dataset.useridReserva || '';
        byId('plt-selected-reserva').value = td.dataset.nameReserva || '';
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function openModal(ctx) {
        modalCtx = ctx || 'main';
        byId('plt-modal-title').textContent = (modalCtx === 'reserva') ? 'Selecionar Técnico Reserva' : 'Selecionar Técnico de Plantão';
        byId('plt-modal').style.display = 'block';
        byId('plt-modal-bg').style.display = 'block';
    }

    function closeModal() {
        byId('plt-modal').style.display = 'none';
        byId('plt-modal-bg').style.display = 'none';
    }

    function pickUser(userid, displayName) {
        var reserva = (modalCtx === 'reserva');
        byId(reserva ? 'userid_reserva' : 'userid').value = userid;
        byId(reserva ? 'plt-selected-reserva' : 'plt-selected-name').value = displayName;
        closeModal();
    }

    /* Autocomplete montado com createElement/textContent: o nome nunca é interpretado como HTML. */
    function appendHighlighted(parent, text, query) {
        var lower = text.toLowerCase();
        var q = query.toLowerCase();
        var pos = 0;
        var idx;
        while (q && (idx = lower.indexOf(q, pos)) !== -1) {
            if (idx > pos) parent.appendChild(document.createTextNode(text.slice(pos, idx)));
            var mark = document.createElement('mark');
            mark.textContent = text.slice(idx, idx + q.length);
            parent.appendChild(mark);
            pos = idx + q.length;
        }
        if (pos < text.length) parent.appendChild(document.createTextNode(text.slice(pos)));
    }

    function closeDropdown(dd) {
        dd.replaceChildren();
        dd.classList.remove('open');
    }

    function buildDropdown(ddId, hiddenId, inputId, q) {
        var dd = byId(ddId);
        closeDropdown(dd);
        if (!q) return;

        var qL = q.toLowerCase();
        var matches = PLT_USERS.filter(function(u) { return u.name.toLowerCase().indexOf(qL) !== -1; });
        if (!matches.length) return;

        matches.forEach(function(u) {
            var item = document.createElement('div');
            item.className = 'plt-ac-item';
            appendHighlighted(item, u.name, q);
            item.addEventListener('mousedown', function(ev) {
                ev.preventDefault();
                byId(hiddenId).value = u.userid;
                byId(inputId).value = u.display;
                closeDropdown(dd);
            });
            dd.appendChild(item);
        });
        dd.classList.add('open');
    }

    /* Copia o fundo opaco da página para os dropdowns, para funcionarem em qualquer tema. */
    function applyThemeBackground() {
        var el = document.querySelector('.plt-wrap');
        var bg = '';
        while (el) {
            var c = getComputedStyle(el).backgroundColor;
            if (c && c !== 'transparent' && c !== 'rgba(0, 0, 0, 0)') { bg = c; break; }
            el = el.parentElement;
        }
        document.querySelectorAll('.plt-ac-dropdown').forEach(function(dd) { dd.style.backgroundColor = bg || 'Canvas'; });
    }

    function bindAutocomplete(inputId, ddId, hiddenId) {
        var input = byId(inputId);
        if (!input) return;
        input.addEventListener('input', function() { buildDropdown(ddId, hiddenId, inputId, this.value); });
        input.addEventListener('blur', function() { setTimeout(function() { closeDropdown(byId(ddId)); }, 150); });
    }

    // Navegação de mês e time
    document.querySelectorAll('.plt-nav [data-month]').forEach(function(btn) {
        btn.addEventListener('click', function() { navigate(this.dataset.month, this.dataset.year); });
    });
    if (teamSelect) {
        teamSelect.addEventListener('change', function() { navigate(<?= $month ?>, <?= $year ?>); });
    }
    byId('plt-btn-phones').addEventListener('click', function() {
        window.location.href = 'zabbix.php?action=phones.list&usrgrpid=' + encodeURIComponent(teamId());
    });
    byId('plt-btn-audit').addEventListener('click', function() {
        window.location.href = 'zabbix.php?action=plantao.audit&usrgrpid=' + encodeURIComponent(teamId());
    });

    // Calendário: clique no dia preenche o formulário; [x] remove via POST
    document.querySelector('.plt-cal tbody').addEventListener('click', function(ev) {
        var del = ev.target.closest('.plt-del');
        if (del) {
            ev.stopPropagation();
            if (confirm('Remover o plantão deste dia?')) {
                byId('plt-del-date').value = del.dataset.date;
                byId('plt-del-form').submit();
            }
            return;
        }
        var td = ev.target.closest('td[data-date]');
        if (td) selectDay(td);
    });

    // Modal
    document.querySelectorAll('[data-plt-open]').forEach(function(btn) {
        btn.addEventListener('click', function() { openModal(this.dataset.pltOpen); });
    });
    document.querySelectorAll('[data-plt-close]').forEach(function(btn) {
        btn.addEventListener('click', closeModal);
    });
    byId('plt-modal-bg').addEventListener('click', closeModal);
    byId('plt-modal-table').addEventListener('click', function(ev) {
        var link = ev.target.closest('.plt-pick');
        if (!link) return;
        ev.preventDefault();
        pickUser(link.dataset.userid, link.dataset.display);
    });
    document.addEventListener('keydown', function(ev) { if (ev.key === 'Escape') closeModal(); });

    // Formulário
    document.querySelectorAll('[data-save-mode]').forEach(function(btn) {
        btn.addEventListener('click', function() { byId('save_mode').value = this.dataset.saveMode; });
    });
    bindAutocomplete('plt-selected-name', 'plt-ac-dropdown', 'userid');
    bindAutocomplete('plt-selected-reserva', 'plt-ac-dropdown-reserva', 'userid_reserva');

    applyThemeBackground();
    updateWeekInfo();
})();
</script>

<?php
$page_content = ob_get_clean();
$raw = new class($page_content) {
    public function __construct(private string $html) {}
    public function toString(bool $destroy = true): string { return $this->html; }
};

(new CHtmlPage())
    ->setTitle('Escala de Plantão por Equipe')
    ->addItem($raw)
    ->show();
