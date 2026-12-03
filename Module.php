<?php declare(strict_types = 1);

namespace Modules\Plantao;

use Zabbix\Core\CModule,
    APP,
    CMenuItem,
    CMenu,
    CWebUser;

/**
 * As tabelas do módulo NÃO são criadas aqui: a classe CModule do Zabbix 7.4 não possui
 * hooks de instalação/remoção. O DDL fica exclusivamente em install.sql (ver README).
 */
class Module extends CModule {

    public function init(): void {
        // Apenas admins e super admins veem o menu
        if (CWebUser::$data['type'] < USER_TYPE_ZABBIX_ADMIN) {
            return;
        }

        $menu = APP::Component()->get('menu.main');

        $menu->insertAfter(_('Reports'),
            (new CMenuItem(_('Plantão')))->setIcon('zi-calendar-check')
                ->setSubMenu((new CMenu())
                    ->add((new CMenuItem(_('Escala')))->setAction('plantao.list'))
                    ->add((new CMenuItem(_('Telefones')))->setAction('phones.list'))
                    ->add((new CMenuItem(_('Histórico')))->setAction('plantao.audit'))
                )
        );
    }
}
