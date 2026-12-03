<?php declare(strict_types = 1);

namespace Modules\Plantao\Actions;

use CControllerResponseFatal,
    CMessageHelper;

class PlantaoDelete extends PlantaoBase {

    // Sem disableCsrfValidation(): o delete agora é um POST com _csrf_token gerado para 'plantao.delete'.
    // Um GET (ex.: <img src="...plantao.delete...">) não tem o token e é recusado pelo frontend.

    protected function checkInput(): bool {
        $fields = [
            'date'     => 'required|string',
            'usrgrpid' => 'required|db usrgrp.usrgrpid',
            'month'    => 'int32|ge 1|le 12',
            'year'     => 'int32|ge 2000|le 2100'
        ];

        $ret = $this->validateInput($fields) && self::isValidDate($this->getInput('date'));

        if (!$ret) {
            $this->setResponse(new CControllerResponseFatal());
        }

        return $ret;
    }

    protected function doAction(): void {
        $date = $this->getInput('date');
        $usrgrpid = (string) $this->getInput('usrgrpid');

        DBstart();

        // Lê o que existe antes de apagar, para registrar no histórico.
        $rows = DBfetchArray(DBselect(
            'SELECT role_type, userid FROM module_plantao_schedule' .
            ' WHERE usrgrpid = ' . zbx_dbstr($usrgrpid) .
            ' AND schedule_date = ' . zbx_dbstr($date)
        ));

        $ok = (bool) DBexecute(
            'DELETE FROM module_plantao_schedule' .
            ' WHERE usrgrpid = ' . zbx_dbstr($usrgrpid) .
            ' AND schedule_date = ' . zbx_dbstr($date)
        );

        foreach ($rows as $row) {
            if (!$ok) {
                break;
            }
            $ok = $this->audit('schedule', 'delete', [
                'usrgrpid'      => $usrgrpid,
                'schedule_date' => $date,
                'role_type'     => $row['role_type'],
                'old_value'     => $this->describeUser((string) $row['userid'])
            ]);
        }

        $ok = DBend($ok);

        if ($ok) {
            CMessageHelper::setSuccessTitle('Plantão do dia removido com sucesso.');
        }
        else {
            CMessageHelper::setErrorTitle('Não foi possível remover o plantão do dia.');
        }

        $this->redirectTo('plantao.list', [
            'usrgrpid' => $usrgrpid,
            'month'    => $this->getInput('month', date('n')),
            'year'     => $this->getInput('year', date('Y'))
        ]);
    }
}
