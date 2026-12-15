#!/usr/bin/env bash
set -euo pipefail

BASE="${BASE:-http://localhost:8000/api/v1}"
OUT="${OUT:-/tmp/electroboutique-v1-reference}"
mkdir -p "$OUT"

request() {
    local name="$1"
    shift
    curl -sS -o "$OUT/$name.json" -w '%{http_code}' "$@" > "$OUT/$name.status"
}

request liste "$BASE/commandes"
request une "$BASE/commandes/1"
request introuvable "$BASE/commandes/999999"

numero="API-REGRESSION-$(date +%s)"
request creation -X POST "$BASE/commandes" \
    -H 'Content-Type: application/json' \
    -d "{\"numero\":\"$numero\",\"client_id\":1,\"statut_id\":1}"
id="$(php -r '$d=json_decode(file_get_contents($argv[1]), true); echo $d["id"] ?? "";' "$OUT/creation.json")"
if [[ -z "$id" ]]; then
    echo 'La création de référence a échoué; consultez creation.json.' >&2
    exit 1
fi

request validation -X POST "$BASE/commandes" \
    -H 'Content-Type: application/json' \
    -d '{"numero":"","client_id":0,"statut_id":0}'
request modification -X PUT "$BASE/commandes/$id" \
    -H 'Content-Type: application/json' \
    -d '{"notes":"Test de non-régression API v1"}'
request suppression -X DELETE "$BASE/commandes/$id"

echo "Réponses v1 enregistrées dans $OUT"
