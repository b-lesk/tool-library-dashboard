#!/bin/bash
# Smoke test: log in as each role, hit every page, run each POST action.
B=http://127.0.0.1:8765
J=$(mktemp); H=$(mktemp)
fail=0
check() { if echo "$2" | grep -q "$3"; then echo "PASS $1"; else echo "FAIL $1"; echo "$2" | head -20; fail=1; fi; }
nofatal() { if echo "$2" | grep -qiE "fatal|warning|deprecated|uncaught"; then echo "FAIL $1 (php error)"; echo "$2" | grep -iE "fatal|warning|deprecated|uncaught" | head; fail=1; fi; }

r=$(curl -s -o /dev/null -w '%{redirect_url}' $B/index.php); check "logged-out redirects" "$r" "login.php"
r=$(curl -s -c $J -b $J -d username=manager -d password=wrong $B/login.php); check "bad password" "$r" "Wrong username"
curl -s -c $J -b $J -d username=manager -d password=demo123 $B/login.php >/dev/null
for p in index.php "index.php?search=drill" "index.php?status=On+loan" "index.php?category=Garden" add_tool.php tool.php?id=1 tool.php?id=999 report_repairs.php "report_repairs.php?category=Power+tools" "report_repairs.php?category=Ladders" report_monthly.php; do
  r=$(curl -s -b $J "$B/$p"); nofatal "$p" "$r"
done
r=$(curl -s -b $J $B/index.php); check "dashboard counts" "$r" "out on loan"
r=$(curl -s -b $J "$B/index.php?status=On+loan"); check "status filter" "$r" "Orbital sander"
r=$(curl -s -b $J "$B/index.php?search=drill"); check "search" "$r" "Cordless drill"
r=$(curl -s -b $J "$B/report_repairs.php?category=Power+tools"); check "repair drill-down" "$r" "Circular saw"
r=$(curl -s -b $J "$B/report_repairs.php"); check "repair total" "$r" '\$70.49'
r=$(curl -s -b $J "$B/report_monthly.php"); check "monthly report" "$r" "December 2026"
r=$(curl -s -b $J -d action=return $B/tool.php?id=1); check "return" "$r" "Marked as returned"
r=$(curl -s -b $J -d action=checkout -d member_id=3 -d due_on=2026-12-20 $B/tool.php?id=1); check "checkout" "$r" "Checked out"
r=$(curl -s -b $J -d action=repair -d repaired_on=2026-12-09 -d cost=5 -d note=Chuck $B/tool.php?id=1); check "repair log" "$r" "Repair logged"
r=$(curl -s -b $J -d name=Jigsaw -d category=Power+tools -d serial_no=DR-1001 -d donated_on=2026-12-01 $B/add_tool.php); check "duplicate serial blocked" "$r" "already on another tool"
r=$(curl -s -o /dev/null -w '%{redirect_url}' -b $J -d name=Jigsaw -d category=Power+tools -d serial_no= -d donated_on=2026-12-01 $B/add_tool.php); check "add tool" "$r" "tool.php?id=9"
r=$(curl -s -b $J -d action=retire $B/tool.php?id=9); check "manager retire" "$r" "Tool retired"

J2=$(mktemp)
curl -s -c $J2 -b $J2 -d username=helper -d password=demo123 $B/login.php >/dev/null
r=$(curl -s -o /dev/null -w '%{redirect_url}' -b $J2 $B/report_repairs.php); check "helper blocked from reports" "$r" "index.php"
r=$(curl -s -b $J2 $B/index.php); if echo "$r" | grep -q report_repairs; then echo "FAIL helper sees report link"; fail=1; else echo "PASS helper menu hides reports"; fi
r=$(curl -s -b $J2 -d action=retire $B/tool.php?id=7); if echo "$r" | grep -q "Tool retired"; then echo "FAIL helper retired a tool"; fail=1; else echo "PASS helper cannot retire"; fi
r=$(curl -s "$B/index.php?search=%27%20OR%201%3D1--" -b $J); check "sql injection in search is inert" "$r" "No tools match"
echo "exit $fail"; exit $fail
