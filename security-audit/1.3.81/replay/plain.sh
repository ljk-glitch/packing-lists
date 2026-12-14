set -eu
echo '557ae14650f1d1984d3213e3fcd8d93a5f11418b3f8026d3a2d5022251163951  php-src.tar.gz' | shasum -a 256 -c -
[ -d php-8.3.0 ] || tar xzf php-src.tar.gz
cd php-8.3.0
sdk=$(xcrun --show-sdk-path)
export LIBXML_CFLAGS="-I$sdk/usr/include/libxml2" LIBXML_LIBS=-lxml2 SQLITE_CFLAGS="-I$sdk/usr/include" SQLITE_LIBS=-lsqlite3 ZLIB_CFLAGS="-I$sdk/usr/include" ZLIB_LIBS=-lz
export CFLAGS="-O0 -Wno-error=implicit-function-declaration"
./configure --disable-all --enable-cli --disable-phpdbg --disable-cgi --enable-ctype --enable-filter --enable-tokenizer --enable-exif --enable-pdo --with-pdo-sqlite --with-sqlite3 --enable-session --with-zlib --enable-dom --enable-simplexml --enable-xml --enable-xmlreader --with-libxml --enable-xmlwriter --with-iconv="$sdk/usr" --enable-fileinfo >../logs/php-configure.log 2>&1 || { tail -12 ../logs/php-configure.log; exit 1; }
make -j 5 sapi/cli/php >../logs/php-plain-make.log 2>&1 || { tail -12 ../logs/php-plain-make.log |cut -c1-160; exit 1; }
sapi/cli/php -n -m
