<?php declare(strict_types = 1);

/**
 * @var CView $this
 * @var array $data
 */

$action_labels = ['add' => 'Inclusão', 'update' => 'Alteração', 'delete' => 'Remoção'];
$entity_labels = ['schedule' => 'Escala', 'phone' => 'Telefone'];
$role_labels   = ['principal' => 'Principal', 'reserva' => 'Reserva'];

$html_output = (new CHtmlPage())->setTitle('Histórico de Plantão');

// Filtro
$filter_form = (new CForm('get'))
    ->setName('audit_filter_form')
    ->addVar('action', 'plantao.audit');

$select_group = (new CSelect('usrgrpid'))
    ->setValue($data['selected_group'])
    ->setAttribute('onchange', 'this.form.submit();');
foreach ($data['groups'] as $group) {
    $select_group->addOption(new CSelectOption($group['usrgrpid'], $group['name']));
}

$select_entity = (new CSelect('entity'))
    ->setValue($data['entity'])
    ->setAttribute('onchange', 'this.form.submit();')
    ->addOptions(CSelect::createOptionsFromArray([
        'all'      => 'Tudo',
        'schedule' => 'Escala',
        'phone'    => 'Telefones'
    ]));

$filter_form->addItem((new CList())
    ->addItem(['Time: ', $select_group])
    ->addItem(['Tipo: ', $select_entity])
);

$html_output->addItem($filter_form);

// Tabela (os componentes CTag escapam o conteúdo automaticamente)
$table = (new CTableInfo())->setHeader([
    'Data/hora', 'Quem', 'Tipo', 'Ação', 'Referência', 'Valor anterior', 'Valor novo'
]);

foreach ($data['rows'] as $row) {
    if ($row['entity'] === 'schedule') {
        $reference = date('d/m/Y', strtotime($row['schedule_date'])) . ' — ' .
            ($role_labels[$row['role_type']] ?? $row['role_type']);
    }
    else {
        $target = trim(($row['target_name'] ?? '') . ' ' . ($row['target_surname'] ?? ''));
        $reference = ($target !== '' ? $target . ' ' : '') .
            '(' . ($row['target_username'] ?? '#' . $row['target_userid']) . ')';
    }

    $table->addRow([
        date('d/m/Y H:i:s', (int) $row['clock']),
        $row['username'],
        $entity_labels[$row['entity']] ?? $row['entity'],
        $action_labels[$row['action']] ?? $row['action'],
        $reference,
        $row['old_value'] !== '' ? $row['old_value'] : '—',
        $row['new_value'] !== '' ? $row['new_value'] : '—'
    ]);
}

$html_output->addItem($table);

if (count($data['rows']) >= $data['limit']) {
    $html_output->addItem(
        (new CDiv('Exibindo os ' . $data['limit'] . ' registros mais recentes.'))->addClass(ZBX_STYLE_GREY)
    );
}

$html_output->show();
