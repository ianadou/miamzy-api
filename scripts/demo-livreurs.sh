#!/usr/bin/env bash
set -euo pipefail

api="${MIAMZY_API_URL:-http://localhost:8080/v1}"
flooding_courier=1
regular_courier=2
burst_size=50
regular_interval_seconds=5

send_position() {
    curl --silent --output /dev/null --write-out '%{http_code}\n' \
        --request PUT "$api/couriers/$1/position" \
        --header 'Content-Type: application/json' \
        --data "{\"latitude\": $2, \"longitude\": $3}"
}

flood() {
    local urls=()
    for _ in $(seq "$burst_size"); do
        urls+=(--output /dev/null "$api/couriers/$flooding_courier/position")
    done
    curl --silent --write-out '%{http_code}\n' --request PUT \
        --header 'Content-Type: application/json' \
        --data '{"latitude": 45.764, "longitude": 4.8357}' \
        "${urls[@]}"
}

echo "API : $api"
echo
echo "Livreur $regular_courier, envoi 1 : $(send_position "$regular_courier" 45.751 4.831)"

echo "Livreur $flooding_courier envoie $burst_size positions d'un coup, réponses reçues :"
TIMEFORMAT="  durée de la rafale : %R s"
time flood | sort | uniq -c | sed 's/^ */  /'

for send in 2 3; do
    sleep "$regular_interval_seconds"
    echo "Livreur $regular_courier, envoi $send : $(send_position "$regular_courier" "45.75$send" "4.83$send")"
done

echo
echo "Un client lit la position du livreur $regular_courier :"
curl --silent "$api/couriers/$regular_courier/position"
echo
