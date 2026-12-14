serve_local(){
  php -n -d memory_limit=512M -S 127.0.0.1:8080 -t wordpress "$PWD/router.php" >>logs/server.log 2>&1 &
  fixture_pid=$!
  trap 'kill "$fixture_pid" 2>/dev/null || true' EXIT
  sleep 1
  kill -0 "$fixture_pid"
}
stop_local(){
  kill "$fixture_pid"
  wait "$fixture_pid" || true
  trap - EXIT
}
