<?php declare(strict_types = 1);

namespace Modules\Plantao\Actions;

use CControllerResponseData,
    CControllerResponseFatal;

/**
 * Histórico de alterações da escala e dos telefones (tabela module_plantao_audit).
 * Mostra apenas os registros dos times que o usuário pode gerenciar.
 */
class PlantaoAudit extends PlantaoBase {

    private const LIMIT = 500;

    public function init(): void {
        // Tela somente leitura (GET), não altera dados: dispensa CSRF.
        $this->disableCsrfValidation();
    }

    protected function checkInput(): bool {
        $fields = [
            'usrgrpid' => 'db usrgrp.usrgrpid',
            'entity'   => 'in all,schedule,phone'
        ];

        $ret = $this->validateInput($fields);

        if (!$ret) {
            $this->setResponse(new CControllerResponseFatal());
        }

        return $ret;
    }

    protected function doAction(): void {
        $manageable = $this->getManageableGroups();

        $groups = [];
        foreach ($manageable as $usrgrpid => $name) {
            $groups[] = ['usrgrpid' => (string) $usrgrpid, 'name' => $name];
        }

        $selected_group = $this->resolveSelectedGroup();
        $entity = $this->getInput('entity', 'all');

        $rows = [];
        if ($selected_group !== '0') {
            $sql = 'SELECT a.auditid, a.clock, a.userid, a.username, a.entity, a.action, a.usrgrpid,' .
                ' a.target_userid, a.schedule_date, a.role_type, a.old_value, a.new_value,' .
                ' u.name AS target_name, u.surname AS target_surname, u.username AS target_username' .
                ' FROM module_plantao_audit a' .
                ' LEFT JOIN users u ON u.userid = a.target_userid' .
                ' WHERE a.usrgrpid = ' . zbx_dbstr($selected_group);

            if ($entity !== 'all') {
                $sql .= ' AND a.entity = ' . zbx_dbstr($entity);
            }

            $sql .= ' ORDER BY a.clock DESC, a.auditid DESC';

            $rows = DBfetchArray(DBselect($sql, self::LIMIT));
        }

        $response = new CControllerResponseData([
            'groups'         => $groups,
            'selected_group' => $selected_group,
            'entity'         => $entity,
            'rows'           => $rows,
            'limit'          => self::LIMIT
        ]);

        $response->setTitle('Histórico de Plantão');
        $this->setResponse($response);
    }
}
