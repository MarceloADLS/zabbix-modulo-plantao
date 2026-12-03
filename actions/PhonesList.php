<?php declare(strict_types = 1);

namespace Modules\Plantao\Actions;

use CControllerResponseData,
    CControllerResponseFatal;

class PhonesList extends PlantaoBase {

    public function init(): void {
        // Tela somente leitura (GET), não altera dados: dispensa CSRF.
        $this->disableCsrfValidation();
    }

    protected function checkInput(): bool {
        $fields = [
            'usrgrpid' => 'db usrgrp.usrgrpid'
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

        // 2. Usuários do time selecionado
        $users = [];
        if ($selected_group !== '0') {
            $result = DBselect(
                'SELECT DISTINCT u.userid, u.name, u.surname, u.username,' .
                ' COALESCE(p.phone, \'\') AS phone' .
                ' FROM users u' .
                ' JOIN users_groups ug ON ug.userid = u.userid' .
                ' LEFT JOIN module_plantao_phones p ON p.userid = u.userid' .
                ' WHERE ug.usrgrpid = ' . zbx_dbstr($selected_group) .
                ' ORDER BY u.name, u.surname'
            );

            while ($row = DBfetch($result)) {
                $users[] = $row;
            }
        }

        $response = new CControllerResponseData([
            'groups'         => $groups,
            'selected_group' => $selected_group,
            'users'          => $users
        ]);

        $response->setTitle('Telefones de Plantão por Time');
        $this->setResponse($response);
    }
}
