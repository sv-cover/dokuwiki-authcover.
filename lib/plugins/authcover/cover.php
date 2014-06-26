<?php

namespace cover\session;

defined('COVER_SESSION_COOKIE_NAME') || define('COVER_SESSION_COOKIE_NAME', 'cover_app_session_id');

defined('COVER_ROOT_URL') || define('COVER_ROOT_URL', 'https://www.svcover.nl/');

function http_json_request($url, array $data = null)
{
	$options = array(
	    'http' => \is_array($data)
	    	? array(
				'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
				'method'  => 'POST',
				'content' => \http_build_query($data, 0, '&'))
		    : array(
		    	'method'  => 'GET')
	);

	$context  = \stream_context_create($options);

	$response = \file_get_contents($url, false, $context);

	if (!$response)
		throw new APIException('No response');

	$data = \json_decode($response);

	if ($data === null)
		throw new APIException('Response could not be parsed as JSON: <pre>' . \htmlentities($response) . '</pre>');

	return $data;
}

class APIException extends \RuntimeException {}

function get_session_id()
{
	// Is there a local session id?
	if (!empty($_COOKIE[COVER_SESSION_COOKIE_NAME]))
		return $_COOKIE[COVER_SESSION_COOKIE_NAME];

	// Is there a cover website global session id available?
	if (!empty($_COOKIE['cover_session_id']))
		return $_COOKIE['cover_session_id'];

	return null;
}

function get_session()
{
	static $session = null;

	// If both not, bail out. I have no place else to look :(
	if (!$session_id = get_session_id())
		return false;

	if ($session !== null)
		return $session;

	$data = array('session_id' => $session_id);

	$response = http_json_request(COVER_ROOT_URL . 'api.php?method=session_get_member', $data);

	if (!$response->result)
		$session = false;

	return $session = $response->result;
}

function logged_in()
{
	return get_session() !== false;
}

function create($email, $password, $application, &$error = null)
{
	$data = \compact('email', 'password', 'application');

	$response = http_json_request(COVER_ROOT_URL . 'api.php?method=session_create', $data);

	if ($response->result) {
		\setcookie(COVER_SESSION_COOKIE_NAME, $response->result->session_id, \time() + 7 * 24 * 3600, '/');
		return true;
	}
	else {
		$error = $response->error;
		return false;
	}
}

function destroy()
{
	if (!isset($_COOKIE[COVER_SESSION_COOKIE_NAME]))
		return null;

	$data = array('session_id' => $_COOKIE[COVER_SESSION_COOKIE_NAME]);

	$response = http_json_request(COVER_ROOT_URL . 'api.php?method=session_destroy', $data);

	\setcookie(COVER_SESSION_COOKIE_NAME, '', \time() - 24 * 3600, '/');
}

function status()
{
	$session = get_session();

	if (!$session)
		$content = '<a id="login-link" class="button" href="/:login">Log in</a>';
	else
		$content = sprintf('Logged in as %s.
			<a class="button" href="%s">Log out</a>',
			$session->voornaam, 
			!empty($_COOKIE[COVER_SESSION_COOKIE_NAME])
				? '/:logout'
				: COVER_ROOT_URL . 'dologout.php?referrer=' . \rawurlencode('https://sd.svcover.nl/')
			);

	return \sprintf('<div class="session">%s</div>', $content);
}

function get_user($user_id)
{
	$data = array(
		'method' => 'get_member',
		'member_id' => (int) $user_id
	);

	if ($session = get_session())
		$data['session_id'] = get_session_id();

	$query = \http_build_query($data, null, '&');
	
	$response = http_json_request(COVER_ROOT_URL . 'api.php?' . $query);

	return $response->result;
}

function get_committees()
{
	$session = get_session();

	if (!$session)
		return array();

	$response = http_json_request(COVER_ROOT_URL . 'api.php?method=get_committees&member_id=' . $session->id);

	return $response->result;
}
