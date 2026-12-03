<?php declare(strict_types = 1);

namespace Modules\Plantao\Actions;

use CControllerResponseFatal,
    CMessageHelper,
    CWebUser;

class PlantaoSave extends PlantaoBase {

    // Sem disableCsrfValidation(): o frontend valida o _csrf_token gerado para 'plantao.save'.

    protected function checkInput(): bool {
        $fields = [
            'usrgrpid'       => 'required|db usrgrp.usrgrpid',
            // Vazio = remover o técnico daquele papel; a validação de id é feita em doAction().
            'userid'         => 'string',
            'userid_reserva' => 'string',
            'schedule_date'  => 'required|string',
            'save_mode'      => 'in day,week',
            'month'          => 'int32|ge 1|le 12',
            'year'           => 'int32|ge 2000|le 2100'
        ];

        $ret = $this->validateInput($fields);

        if (!$ret) {
            $this->setResponse(new CControllerResponseFatal());
        }

        return $ret;
    }

    protected function doAction(): void {
        $usrgrpid  = (string) $this->getInput('usrgrpid');
        $base_date = $this->getInput('schedule_date');
        $uid_main  = trim($this->getInput('userid', ''));
        $uid_res   = trim($this->getInput('userid_reserva', ''));
        $mode      = $this->getInput('save_mode', 'day');

        $redirect_args = [
            'usrgrpid' => $usrgrpid,
            'month'    => $this->getInput('month', date('n')),
            'year'     => $this->getInput('year', date('Y'))
        ];

        // Valida data e ids antes de tocar no banco.
        $error = null;
        if (!self::isValidDate($base_date)) {
            $error = 'Data inválida.';
        }
        else {
            foreach (['principal' => $uid_main, 'reserva' => $uid_res] as $role => $uid) {
                if ($uid === '') {
                    continue;
                }
                if (!ctype_digit($uid) || !$this->isGroupMember($uid, $usrgrpid)) {
                    $error = 'O técnico ' . $role . ' selecionado não é membro do time.';
                    break;
                }
            }
        }

        if ($error !== null) {
            CMessageHelper::setErrorTitle($error);
            $this->redirectTo('plantao.list', $redirect_args);
            return;
        }

        // Monta a lista de datas que serão afetadas
        $target_dates = [];
        if ($mode === 'week') {
            // Pega a segunda-feira da semana selecionada e varre até domingo
            $dt = new \DateTime($base_date);
            $dow = (int) $dt->format('N');
            if ($dow > 1) {
                $dt->modify('-' . ($dow - 1) . ' days');
            }
            for ($i = 0; $i < 7; $i++) {
                $target_dates[] = $dt->format('Y-m-d');
                $dt->modify('+1 day');
            }
        }
        else {
            $target_dates[] = $base_date;
        }

        $current_user = (string) (CWebUser::$data['userid'] ?? '0');
        $now = time();

        DBstart();
        $ok = true;

        foreach ($target_dates as $date) {
            foreach (['principal' => $uid_main, 'reserva' => $uid_res] as $role => $new_uid) {
                if (!$ok) {
                    break 2;
                }
                $ok = $this->saveRole($usrgrpid, $date, $role, $new_uid, $current_user, $now);
            }
        }

        $ok = DBend($ok);

        if ($ok) {
            CMessageHelper::setSuccessTitle($mode === 'week' ? 'Escala da semana inteira gerada.' : 'Plantão diário atualizado.');
        }
        else {
            CMessageHelper::setErrorTitle('Não foi possível salvar a escala.');
        }

        $this->redirectTo('plantao.list', $redirect_args);
    }

    /**
     * Grava (ou remove) um papel de um dia e registra a alteração no histórico.
     * Só gera linha de histórico quando o valor realmente muda.
     */
    private function saveRole(string $usrgrpid, string $date, string $role, string $new_uid, string $current_user,
            int $now): bool {
        $old = DBfetch(DBselect(
            'SELECT userid FROM module_plantao_schedule' .
            ' WHERE usrgrpid = ' . zbx_dbstr($usrgrpid) .
            ' AND schedule_date = ' . zbx_dbstr($date) .
            ' AND role_type = ' . zbx_dbstr($role)
        ));
        $old_uid = $old ? (string) $old['userid'] : '';

        if ($old_uid === $new_uid) {
            return true;
        }

        if ($new_uid === '') {
            $ok = DBexecute(
                'DELETE FROM module_plantao_schedule' .
                ' WHERE usrgrpid = ' . zbx_dbstr($usrgrpid) .
                ' AND schedule_date = ' . zbx_dbstr($date) .
                ' AND role_type = ' . zbx_dbstr($role)
            );
            $action = 'delete';
        }
        else {
            $ok = DBexecute(
                'INSERT INTO module_plantao_schedule (usrgrpid, userid, role_type, schedule_date, created_by, created_at)' .
                ' VALUES (' . zbx_dbstr($usrgrpid) . ', ' . zbx_dbstr($new_uid) . ', ' . zbx_dbstr($role) . ', ' .
                    zbx_dbstr($date) . ', ' . zbx_dbstr($current_user) . ', ' . $now . ')' .
                ' ON CONFLICT (usrgrpid, schedule_date, role_type) DO UPDATE SET' .
                ' userid = EXCLUDED.userid, created_by = EXCLUDED.created_by, created_at = EXCLUDED.created_at'
            );
            $action = ($old_uid === '') ? 'add' : 'update';
        }

        return $ok && $this->audit('schedule', $action, [
            'usrgrpid'      => $usrgrpid,
            'schedule_date' => $date,
            'role_type'     => $role,
            'old_value'     => $this->describeUser($old_uid),
            'new_value'     => $this->describeUser($new_uid)
        ]);
    }
}

