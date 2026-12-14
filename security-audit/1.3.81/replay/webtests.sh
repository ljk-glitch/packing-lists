set -u
source env.sh
: >logs/web-exits.txt
cd run
for suite in stabilization schema browser browser-extra;do
 node -r ../launch.cjs tests/$suite.test.js >../logs/$suite.log 2>&1
 echo "$suite $?" | tee -a ../logs/web-exits.txt
done
cd ..
for suite in extra repeat recovery;do
 node $suite.cjs >logs/$suite.log 2>&1;echo "$suite $?" | tee -a logs/web-exits.txt
done
