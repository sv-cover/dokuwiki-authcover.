<?php
if (!defined('DOKU_INC')) die();

// Use the actual cover cookies
define('COVER_SESSION_COOKIE_NAME', 'cover_session_id');

require_once dirname(__FILE__) . '/cover.php';

class auth_plugin_authcover extends DokuWiki_Auth_Plugin
{
	public function __construct()
	{
		parent::__construct();

		$this->cando['external'] = true;
		$this->cando['logout'] = true;
	}

	public function trustExternal($user, $pass, $sticky = false)
	{
		global $USERINFO;

		// Someone tried to log in
		if (!empty($user))
		{
			$_SERVER['REMOTE_USER'] = $user;

			$session = \cover\session\create($user, $pass, 'wiki', $errors);

			if ($session === false) {
				msg($lang['badlogin'],-1);
				auth_logoff(); // needs implementation of logOff() method
				return false;
			}

			$user_details = $session->details;
		}
		else
		{
			$user_details = \cover\session\get_session();
		}

		if ($user_details)
		{
			$_SERVER['REMOTE_USER'] = $user_details->id;

			$USERINFO['name'] = $this->_userFullName($user_details);
			$USERINFO['mail'] = $user_details->email;
			$USERINFO['grps'] = $this->_getCompatibleGroups();
			return true;
		}
	}

	private function _userFullName($details)
	{
		return $details->voornaam
			. (trim($details->tussenvoegsel)
			 	? ' ' . trim($details->tussenvoegsel)
			 	: '')
			. ' ' . $details->achternaam;
	}

	private function _getCompatibleGroups()
	{
		$committees = \cover\session\get_committees();

		// By default all members are member of the group user
		$groups = array('user');

		// Add all the committee's he is part of
		foreach ($committees as $login => $name)
			$groups[] = $login;

		// If the member is part of webcie, he is also admin.
		if (in_array('webcie', $groups))
			$groups[] = 'admin';

		return $groups;
	}

	public function getUserData($user_id, $requireGroups = true)
	{
		if (!ctype_digit((string) $user_id))
			return null;

		$details = \cover\session\get_user($user_id);

		if (!$details)
			return null;

		if ($details->voornaam === null && $details->achternaam === null)
			$details->voornaam = '[Hidden]';

		return array(
			'name' => $this->_userFullName($details),
			'mail' => $details->email
		);
	}

	public function logOff()
	{
		\cover\session\destroy();
	}
}
