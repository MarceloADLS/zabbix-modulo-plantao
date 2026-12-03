<?php declare(strict_types = 1);

namespace Modules\Plantao\Actions;

use CController,
    CControllerResponseRedirect,
    CUrl,
    CWebUser;

/**
 * Base comum das actions do módulo.
 *
 * Regra de acesso por time (issue de permissões):
 *  - Super Admin gerencia todos os grupos de usuários;
 *  - Admin gerencia apenas os grupos dos quais é membro;
 *  - User comum não acessa o módulo.
 */
abstract class PlantaoBase extends CController {

    private ?array $manageable_groups = null;

    public function checkPermissions(): bool {
        if ($this->getUserType() < USER_TYPE_ZABBIX_ADMIN) {
            return false;
        }

        // Toda action que recebe um time só prossegue se o usuário puder gerenciá-lo.
        if ($this->hasInput('usrgrpid')) {
            return $this->canManageGroup((string) $this->getInput('usrgrpid'));
        }

        return true;
    }

    /**
     * Grupos que o usuário logado pode gerenciar, ordenados por nome.
     *
     * @return array  [usrgrpid => name]
     */
    protected function getManageableGroups(): array {
        if ($this->manageable_groups !== null) {
            return $this->manageable_groups;
        }

        if ($this->getUserType() == USER_TYPE_SUPER_ADMIN) {
            $sql = 'SELECT g.usrgrpid, g.name FROM usrgrp g ORDER BY g.name';
        }
        else {
            $sql = 'SELECT g.usrgrpid, g.name FROM usrgrp g' .
                ' JOIN users_groups ug ON ug.usrgrpid = g.usrgrpid' .
                ' WHERE ug.userid = ' . zbx_dbstr(CWebUser::$data['userid']) .
                ' ORDER BY g.name';
        }

        $this->manageable_groups = [];
        $result = DBselect($sql);
        while ($row = DBfetch($result)) {
            $this->manageable_groups[(string) $row['usrgrpid']] = $row['name'];
        }

        return $this->manageable_groups;
    }

    protected function canManageGroup(string $usrgrpid): bool {
        return array_key_exists($usrgrpid, $this->getManageableGroups());
    }

    /**
     * Resolve o time selecionado: o informado na URL (já validado em checkPermissions)
     * ou o primeiro time gerenciável. Retorna '0' quando não há nenhum.
     */
    protected function resolveSelectedGroup(): string {
        if ($this->hasInput('usrgrpid')) {
            return (string) $this->getInput('usrgrpid');
        }

        $groups = $this->getManageableGroups();

        return $groups ? (string) array_key_first($groups) : '0';
    }

    protected function isGroupMember(string $userid, string $usrgrpid): bool {
        return (bool) DBfetch(DBselect(
            'SELECT 1 FROM users_groups' .
            ' WHERE userid = ' . zbx_dbstr($userid) .
            ' AND usrgrpid = ' . zbx_dbstr($usrgrpid)
        ));
    }

    /**
     * Descrição legível de um usuário para o histórico: "Nome Sobrenome (username) #userid".
     * Guardamos o texto (e não só o id) para o histórico continuar legível se o usuário for removido.
     */
    protected function describeUser(?string $userid): string {
        if ($userid === null || $userid === '') {
            return '';
        }

        $user = DBfetch(DBselect(
            'SELECT name, surname, username FROM users WHERE userid = ' . zbx_dbstr($userid)
        ));

        if (!$user) {
            return '#' . $userid;
        }

        $fullname = trim($user['name'] . ' ' . $user['surname']);

        return ($fullname !== '' ? $fullname . ' ' : '') . '(' . $user['username'] . ') #' . $userid;
    }

    /**
     * Grava uma linha no histórico (tabela somente inserção module_plantao_audit).
     *
     * @param string $entity  'schedule' | 'phone'
     * @param string $action  'add' | 'update' | 'delete'
     */
    protected function audit(string $entity, string $action, array $data): bool {
        $row = $data + [
            'usrgrpid'      => '0',
            'target_userid' => '0',
            'schedule_date' => null,
            'role_type'     => null,
            'old_value'     => '',
            'new_value'     => ''
        ];

        return (bool) DBexecute(
            'INSERT INTO module_plantao_audit' .
            ' (clock, userid, username, entity, action, usrgrpid, target_userid, schedule_date, role_type, old_value, new_value)' .
            ' VALUES (' .
                time() . ', ' .
                zbx_dbstr(CWebUser::$data['userid'] ?? '0') . ', ' .
                zbx_dbstr(CWebUser::$data['username'] ?? '') . ', ' .
                zbx_dbstr($entity) . ', ' .
                zbx_dbstr($action) . ', ' .
                zbx_dbstr($row['usrgrpid']) . ', ' .
                zbx_dbstr($row['target_userid']) . ', ' .
                ($row['schedule_date'] === null ? 'NULL' : zbx_dbstr($row['schedule_date'])) . ', ' .
                ($row['role_type'] === null ? 'NULL' : zbx_dbstr($row['role_type'])) . ', ' .
                zbx_dbstr($row['old_value']) . ', ' .
                zbx_dbstr($row['new_value']) .
            ')'
        );
    }

    /**
     * Valida uma data no formato estrito Y-m-d.
     */
    protected static function isValidDate(string $date): bool {
        $dt = \DateTime::createFromFormat('!Y-m-d', $date);

        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    /**
     * Redireciona pelo ciclo de resposta do frontend (substitui header('Location') + exit).
     */
    protected function redirectTo(string $action, array $args = []): void {
        $url = (new CUrl('zabbix.php'))->setArgument('action', $action);

        foreach ($args as $key => $value) {
            $url->setArgument($key, $value);
        }

        $this->setResponse(new CControllerResponseRedirect($url));
    }
}
