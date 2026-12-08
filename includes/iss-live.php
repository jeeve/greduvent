<?php
// Renvoie l'identifiant YouTube du direct en cours sur la chaîne NASA
// (vues de la station spatiale internationale la plupart du temps).
// La NASA relance régulièrement ce direct sous un nouvel identifiant :
// on le récupère donc dynamiquement, avec un cache d'une heure et un identifiant de secours.
function iss_live_video_id() {
	$secours = 'zY-ep8L9KGQ';
	$cache = sys_get_temp_dir() . '/greduvent-iss-live.txt';

	if (is_file($cache) && time() - filemtime($cache) < 3600) {
		$id = trim(@file_get_contents($cache));
		if (preg_match('/^[\w-]{11}$/', $id)) {
			return $id;
		}
	}

	$url = 'https://www.youtube.com/@NASA/live';
	$headers = array('Accept-Language: fr', 'Cookie: SOCS=CAI; CONSENT=YES+');

	$ctx = stream_context_create(array('http'=>
		array(
			'timeout' => 5,
			'header' => implode("\r\n", $headers) . "\r\n",
		)
	));
	$contents = @file_get_contents($url, false, $ctx);

	// certains hébergeurs désactivent allow_url_fopen : on tente alors cURL
	if ($contents === false && function_exists('curl_init')) {
		$ch = curl_init($url);
		curl_setopt_array($ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_TIMEOUT => 5,
			CURLOPT_HTTPHEADER => $headers,
		));
		$contents = curl_exec($ch);
		curl_close($ch);
	}

	if ($contents !== false && (
		preg_match('#<link rel="canonical" href="https://www\.youtube\.com/watch\?v=([\w-]{11})"#', $contents, $m)
		|| preg_match('#<meta property="og:url" content="https://www\.youtube\.com/watch\?v=([\w-]{11})"#', $contents, $m)
	)) {
		@file_put_contents($cache, $m[1]);
		return $m[1];
	}

	// échec : on réessaiera dans une heure, en conservant le dernier identifiant connu
	if (is_file($cache)) {
		@touch($cache);
		$id = trim(@file_get_contents($cache));
		if (preg_match('/^[\w-]{11}$/', $id)) {
			return $id;
		}
	}
	return $secours;
}
?>
