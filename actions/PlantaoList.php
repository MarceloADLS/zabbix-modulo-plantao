<?php declare(strict_types = 1);

namespace Modules\Plantao\Actions;

use CControllerResponseData,
    CControllerResponseFatal;

class PlantaoList extends PlantaoBase {

    public function init(): void {
        // Tela somente leitura (GET), não altera dados: dispensa CSRF.
        $this->disableCsrfValidation();
    }

    protected function checkInput(): bool {
        $fields = [
            'usrgrpid' => 'db usrgrp.usrgrpid',
            'month'    => 'int32|ge 1|le 12',
            'year'     => 'int32|ge 2000|le 2100'
        ];

        $ret = $this->validateInput($fields);

        if (!$ret) {
            $this->setResponse(new CControllerResponseFatal());
        }

        return $ret;
    }

    protected function doAction(): void {
        // 1. Apenas os times que o usuário pode gerenciar
        $groups = [];
        foreach ($this->getManageableGroups() as $usrgrpid => $name) {
            $groups[] = ['usrgrpid' => (string) $usrgrpid, 'name' => $name];
        }

        $selected_group = $this->resolveSelectedGroup();

        $month = (int) $this->getInput('month', date('n'));
        $year  = (int) $this->getInput('year', date('Y'));

        // Define a janela de busca exata do mês selecionado
        $first_day = sprintf('%04d-%02d-01', $year, $month);
        $last_day  = date('Y-m-t', strtotime($first_day));

        $sched_data = [];
        $team_users = [];

        if ($selected_group !== '0') {
            // 2. Plantonistas agendados para o time selecionado no período
            $result = DBselect(
                'SELECT s.schedule_date, s.role_type, u.userid, u.name, u.surname, u.username,' .
                ' COALESCE(p.phone, \'\') AS phone' .
                ' FROM module_plantao_schedule s' .
                ' JOIN users u ON u.userid = s.userid' .
                ' LEFT JOIN module_plantao_phones p ON p.userid = u.userid' .
                ' WHERE s.usrgrpid = ' . zbx_dbstr($selected_group) .
                ' AND s.schedule_date >= ' . zbx_dbstr($first_day) .
                ' AND s.schedule_date <= ' . zbx_dbstr($last_day)
            );

            while ($row = DBfetch($result)) {
                $sched_data[$row['schedule_date']][$row['role_type']] = $row;
            }

            // 3. Membros do time para o modal e o autocomplete
            $users_res = DBselect(
                'SELECT u.userid, u.name, u.surname, u.username, COALESCE(p.phone, \'\') AS phone' .
                ' FROM users u' .
                ' JOIN users_groups ug ON ug.userid = u.userid' .
                ' LEFT JOIN module_plantao_phones p ON p.userid = u.userid' .
                ' WHERE ug.usrgrpid = ' . zbx_dbstr($selected_group) .
                ' ORDER BY u.name, u.surname'
            );
            while ($user = DBfetch($users_res)) {
                $team_users[] = $user;
            }
        }

        $response = new CControllerResponseData([
            'groups'         => $groups,
            'selected_group' => $selected_group,
            'sched_data'     => $sched_data,
            'team_users'     => $team_users,
            'month'          => $month,
            'year'           => $year
        ]);

        $response->setTitle('Escala de Plantão por Equipe');
        $this->setResponse($response);
    }
}
