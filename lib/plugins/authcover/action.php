<?php
if (!defined('DOKU_INC')) die();

// Use the actual cover cookies

require_once dirname(__FILE__) . '/cover_sessions.php';

class action_plugin_authcover extends DokuWiki_Action_Plugin
{
    /*
     * plugin should use this method to register its handlers with the dokuwiki's event controller
     */
    public function register(Doku_Event_Handler $controller) 
    {
        $controller->register_hook('ACTION_ACT_PREPROCESS','BEFORE', $this, 'handle_login');
    }

    public function handle_login(&$event, $param)
    {
        global $ID;
        if ($event->data == 'login') {
            $url = \cover\session\get_session_url($this->getConf('cover_login_url'), DOKU_URL . wl($ID));
            header('Location: ' . $url , true, 302);
            die();
        }
    }
}