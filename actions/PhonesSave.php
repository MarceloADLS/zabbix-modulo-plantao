<?php declare(strict_types = 1);

namespace Modules\Plantao\Actions;

use CControllerResponseFatal,
    CMessageHelper;

class PhonesSave extends PlantaoBase {

    // Sem disableCsrfValidation(): o frontend valida o _csrf_token gerado para 'phones.save'.

    protected function checkInput(): bool {
        $fields = [
            'userid'   => 'required|db users.userid',
            'usrgrpid' => 'required|db usrgrp.usrgrpid',
            'phone'    => 'string'
        ];

        $ret = $this->validateInput($fields);

        if (!$ret) {
            $this->setResponse(new CControllerResponseFatal());
        }

        return $ret;
    }

    protected function doAction(): void {
        $userid = (string) $this->getInput('userid');
        $usrgrpid = (string) $this->getInput('usrgrpid');
        $phone = trim($this->getInput('phone', ''));

        // O time já foi validado em checkPermissions(); aqui garantimos que o usuário pertence a ele.
        if (!$this->isGroupMember($userid, $usrgrpid)) {
            CMessageHelper::setErrorTitle('O usuário informado não é membro do time selecionado.');
            $this->redirectTo('phones.list', ['usrgrpid' => $usrgrpid]);
            return;
        }

        if (mb_strlen($phone) > 100) {
            CMessageHelper::setErrorTitle('Telefone muito longo (máximo de 100 caracteres).');
            $this->redirectTo('phones.list', ['usrgrpid' => $usrgrpid]);
            return;
        }

        DBstart();

        $old = DBfetch(DBselect('SELECT phone FROM module_plantao_phones WHERE userid = ' . zbx_dbstr($userid)));
        $old_phone = $old ? $old['phone'] : null;

        $ok = true;
        if ($old_phone !== $phone) {
            $ok = DBexecute(
                'INSERT INTO module_plantao_phones (userid, phone) VALUES (' . zbx_dbstr($userid) . ', ' . zbx_dbstr($phone) . ')' .
                ' ON CONFLICT (userid) DO UPDATE SET phone = EXCLUDED.phone'
            );

            $ok = $ok && $this->audit('phone', $old_phone === null ? 'add' : 'update', [
                'usrgrpid'      => $usrgrpid,
                'target_userid' => $userid,
                'old_value'     => $old_phone ?? '',
                'new_value'     => $phone
            ]);
        }

        $ok = DBend($ok);

        if ($ok) {
            CMessageHelper::setSuccessTitle('Telefone atualizado com sucesso.');
        }
        else {
            CMessageHelper::setErrorTitle('Não foi possível atualizar o telefone.');
        }

        $this->redirectTo('phones.list', ['usrgrpid' => $usrgrpid]);
    }
}
