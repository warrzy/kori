#!/usr/bin/env bash
# CI : si composer.json déclare un paquet absent de composer.lock, met à jour le verrou pour ce
# paquet uniquement (avec ses dépendances) puis exporte le verrou dans le log pour versionnement.
set -euo pipefail
missing=$(php -r '
$j = json_decode(file_get_contents("composer.json"), true);
$l = json_decode(file_get_contents("composer.lock"), true);
$have = array_column(array_merge($l["packages"], $l["packages-dev"]), "name");
foreach (array_keys(($j["require"] ?? []) + ($j["require-dev"] ?? [])) as $p) {
    if (str_contains($p, "/") && ! in_array($p, $have, true)) { echo $p, " "; }
}')
if [ -z "$missing" ]; then echo "composer.lock à jour."; exit 0; fi
echo "Paquets absents du verrou : $missing"
composer update $missing --with-all-dependencies --no-interaction --no-progress --no-scripts
if [ "${EXPORT_LOCK:-0}" = "1" ]; then echo "LOCK-BEGIN"; gzip -9c composer.lock | base64 -w0; echo; echo "LOCK-END"; fi
